const main = Vue.createApp({
    data() {
        return {
            container: "login",    
            adminTab: 'location', 
            currentTab: 'track', 
            loading: false,
            isSettingPin: false,

            userId: null,
            role: "", 
            fullName: "",
            email: "",
            password: "",
            contactNo: "", 
            userPhoto: "",  


            showEditModal: false,
            editForm: {
                fullName: "",
                contactNo: "",
                file: null,
                previewPhoto: null
            },

            errorMessage: "",
            statusMessage: "",

            latitude: null,
            longitude: null,
            pinnedLat: null,
            pinnedLng: null,
            geofenceRadius: 15, 

            map: null,
            workCircle: null,
            userMarker: null,

            attendanceHistory: [], 
            allUsersHistory: [],   
            searchQuery: "",       
            
            signInCount: 0,
            signOutCount: 0
        };
    },

    computed: {
        filteredHistory() {
            if (!this.searchQuery) return this.allUsersHistory;
            const query = this.searchQuery.toLowerCase();
            return this.allUsersHistory.filter(log => {
                return (log.full_name && log.full_name.toLowerCase().includes(query)) || 
                       (log.log_date && log.log_date.includes(query));
            });
        }
    },

    methods: {
        loginUser() {
            if (!this.email || !this.password) {
                this.errorMessage = "Please enter both email and password.";
                return;
            }

            this.loading = true;
            this.errorMessage = "";

            axios.post("php/login.php", {
                email: this.email,
                password: this.password
            })
            .then(response => {
                if (response.data.success) {
                    this.role = (response.data.role == 1) ? "admin" : "worker";
                    this.fullName = response.data.name;
                    this.userId = response.data.user_id; 
                    this.contactNo = response.data.contact_no; 
                    this.userPhoto = response.data.photo;       
                    
                    this.errorMessage = "";
                    this.enterDashboard();
                } else {
                    this.errorMessage = response.data.message || "Invalid login credentials.";
                }
            })
            .catch(error => {
                this.errorMessage = "Server error. Please try again later.";
            })
            .finally(() => {
                this.loading = false;
            });
        },

        registerUser() {
            if (!this.fullName || !this.email || !this.password) {
                this.errorMessage = "All fields are required.";
                return;
            }

            this.loading = true;

            axios.post("php/sign-up.php", {
                fullName: this.fullName,
                email: this.email,
                password: this.password
            })
            .then(response => {
                if (response.data.success) {
                    this.statusMessage = "Registration successful. You can now log in.";
                    this.container = "login";
                    this.fullName = ""; this.email = ""; this.password = "";
                    this.errorMessage = "";
                    this.autoClearMessage();
                } else {
                    this.errorMessage = response.data.message || "Registration failed.";
                }
            })
            .catch(() => {
                this.errorMessage = "Network error during registration.";
            })
            .finally(() => {
                this.loading = false;
            });
        },

        logoutApp() {
            this.container = "login";
            this.userId = null;
            this.email = "";
            this.password = "";
            this.contactNo = "";
            this.userPhoto = "";
            this.showEditModal = false; 
            this.attendanceHistory = [];
            this.allUsersHistory = [];
            if (this.map) {
                this.map.remove();
                this.map = null;
            }
        },

        async enterDashboard() {
            this.container = "dashboard";
            await this.fetchPinnedLocation();
            this.initLocation();
            
            if (this.role === 'admin') {
                this.fetchAllUsersHistory();
            } else {
                this.fetchAttendanceHistory();
            }
        },

        switchAdminTab(tab) {
            this.adminTab = tab;
            if (tab === 'location') {
                this.$nextTick(() => {
                    if (this.map) this.map.invalidateSize();
                });
            }
        },

        openEditProfile() {

            this.editForm.fullName = this.fullName;
            this.editForm.contactNo = this.contactNo || '';
            this.editForm.file = null;
            this.editForm.previewPhoto = null;
            this.showEditModal = true;
        },

        handlePhotoUpload(event) {
            const file = event.target.files[0];
            if (file) {
                this.editForm.file = file;

                this.editForm.previewPhoto = URL.createObjectURL(file);
            }
        },

        async saveProfile() {
            this.loading = true;
            try {

                let formData = new FormData();
                formData.append('fullName', this.editForm.fullName);
                formData.append('contactNo', this.editForm.contactNo);
                formData.append('user_id', this.userId); 

                if (this.editForm.file) {
                    formData.append('photo', this.editForm.file);
                }

                const response = await axios.post("php/update-profile.php", formData, {
                    headers: { 'Content-Type': 'multipart/form-data' }
                });

                if (response.data.success) {

                    this.fullName = this.editForm.fullName;
                    this.contactNo = this.editForm.contactNo;
                    if (response.data.newPhotoName) {
                        this.userPhoto = response.data.newPhotoName;
                    }
                    this.showEditModal = false;
                    this.statusMessage = "Profile updated successfully!";
                } else {
                    this.errorMessage = response.data.message || "Failed to update profile.";
                }
            } catch (error) {
                console.error("Error updating profile:", error);
                this.errorMessage = "An error occurred while saving.";
            } finally {
                this.loading = false;
                this.autoClearMessage();
            }
        },

        async markSignIn() {
            await this.submitAttendance('in');
        },

        async markSignOut() {
            await this.submitAttendance('out');
        },

        async submitAttendance(type) {
            if (this.role === "admin") return;
            this.loading = true;
            
            try {
                const response = await axios.post("php/attendance-check.php", {
                    user_id: this.userId,
                    userLat: this.latitude,
                    userLng: this.longitude,
                    type: type
                });

                if (response.data.success) {
                    if (type === 'in') this.signInCount++;
                    else this.signOutCount++;
                    
                    this.statusMessage = response.data.message; 
                    this.fetchAttendanceHistory(); 
                } else {
                    this.statusMessage = response.data.message;
                }
            } catch (error) {
                this.statusMessage = "Network error.";
            } finally {
                this.loading = false;
                this.autoClearMessage();
            }
        },

        downloadHistoryExcel() {
            if (this.filteredHistory.length === 0) {
                this.errorMessage = "No records available to export.";
                this.autoClearMessage();
                return;
            }

            try {
                const excelData = this.filteredHistory.map(log => ({
                    "Employee Name": log.full_name,
                    "Date": log.log_date,
                    "Time In": log.time_in || '--:--',
                    "Time Out": log.time_out || '--:--',
                    "Status": log.status
                }));

                const worksheet = XLSX.utils.json_to_sheet(excelData);
                const workbook = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(workbook, worksheet, "Attendance Report");

                const wscols = [
                    {wch: 25}, 
                    {wch: 15}, 
                    {wch: 12}, 
                    {wch: 12}, 
                    {wch: 15} 
                ];
                worksheet['!cols'] = wscols;

                const timestamp = new Date().toISOString().slice(0, 10);
                XLSX.writeFile(workbook, `Attendance_Report_${timestamp}.xlsx`);
                
                this.statusMessage = "Export complete!";
                this.autoClearMessage();
            } catch (error) {
                console.error("Excel Export Error:", error);
                this.errorMessage = "Failed to generate Excel file.";
                this.autoClearMessage();
            }
        },

        async fetchPinnedLocation() {
            try {
                const response = await axios.get("php/get-location.php");
                if (response.data.success) {
                    this.pinnedLat = parseFloat(response.data.pinnedLat);
                    this.pinnedLng = parseFloat(response.data.pinnedLng);
                }
            } catch (err) {
                console.error("Could not fetch location:", err);
            }
        },

        async setPinnedLocation() {
            if (this.role !== "admin" || this.isSettingPin) return;
            this.isSettingPin = true;

            navigator.geolocation.getCurrentPosition(async (pos) => {
                this.latitude = pos.coords.latitude;
                this.longitude = pos.coords.longitude;
                this.pinnedLat = this.latitude;
                this.pinnedLng = this.longitude;

                try {
                    const response = await axios.post("php/save-location.php", {
                        pinnedLat: this.pinnedLat,
                        pinnedLng: this.pinnedLng
                    });

                    if (response.data.success) {
                        this.statusMessage = "Work location saved to Database.";
                        this.drawMap();
                    }
                } catch (e) {
                    this.statusMessage = "Database error.";
                } finally {
                    this.isSettingPin = false;
                    this.autoClearMessage();
                }
            }, (err) => {
                this.statusMessage = "Location access denied.";
                this.isSettingPin = false;
            }, { enableHighAccuracy: true });
        },

        initLocation() {
            if (!navigator.geolocation) return;
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    this.latitude = pos.coords.latitude;
                    this.longitude = pos.coords.longitude;
                    this.drawMap();
                },
                (err) => console.error(err),
                { enableHighAccuracy: true } 
            );
        },

        drawMap() {
            const mapDiv = document.getElementById("mapContainer");
            if (!mapDiv || !this.latitude) return;

            if (this.map) this.map.remove();
            
            this.map = L.map("mapContainer").setView([this.latitude, this.longitude], 18); 

            L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                attribution: "&copy; OpenStreetMap"
            }).addTo(this.map);

            L.marker([this.latitude, this.longitude]).addTo(this.map).bindPopup("You are here");

            if (this.role === 'admin') {
                this.map.on('click', async (e) => {
                    const { lat, lng } = e.latlng;
                    this.pinnedLat = lat;
                    this.pinnedLng = lng;
                    try {
                        const res = await axios.post("php/save-location.php", { pinnedLat: lat, pinnedLng: lng });
                        if (res.data.success) {
                            this.statusMessage = "Location updated!";
                            this.drawMap();
                        }
                    } catch (err) { console.error(err); }
                    this.autoClearMessage();
                });
            }

            if (this.pinnedLat && this.pinnedLng) {
                L.marker([this.pinnedLat, this.pinnedLng]).addTo(this.map).bindPopup("Work Location");
                if (this.workCircle) this.workCircle.remove();
                this.workCircle = L.circle([this.pinnedLat, this.pinnedLng], {
                    radius: this.geofenceRadius, 
                    color: '#10b981',
                    fillColor: '#10b981',
                    fillOpacity: 0.2
                }).addTo(this.map);
            }
        },

        async fetchAttendanceHistory() {
            if (!this.userId) return;
            try {
                const response = await axios.get(`php/get-history.php?user_id=${this.userId}`);
                if (response.data.success) {
                    this.attendanceHistory = response.data.history;
                }
            } catch (error) {
                console.error("Error fetching history:", error);
            }
        },

        async fetchAllUsersHistory() {
            try {
                const response = await axios.get("php/get-all-history.php");
                if (response.data.success) {
                    this.allUsersHistory = response.data.history;
                }
            } catch (error) {
                console.error("Error fetching master history:", error);
            }
        },

        autoClearMessage() {
            setTimeout(() => { 
                this.statusMessage = ""; 
                this.errorMessage = ""; 
            }, 5000);
        }
    }
});

main.mount("#MainContainer");