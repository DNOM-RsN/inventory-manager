{{-- Notification Dropdown Component --}}
<div class="relative" x-data="notificationDropdown({{ $unreadCount }})" @click.away="closeDropdown()">
    <!-- Notification Button -->
    <button
        class="relative flex items-center justify-center text-gray-500 transition-colors bg-white border border-gray-200 rounded-full hover:text-dark-900 h-11 w-11 hover:bg-gray-100 hover:text-gray-700 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white"
        @click="toggleDropdown()"
        type="button"
    >
        <!-- Notification Badge -->
        <span x-show="notifying" class="absolute right-0 top-0.5 z-1 h-2 w-2 rounded-full bg-orange-400">
            <span class="absolute inline-flex w-full h-full bg-orange-400 rounded-full opacity-75 -z-1 animate-ping"></span>
        </span>
        <span x-show="unreadCount > 0" x-text="unreadCount" class="unread-count absolute -top-0 -right-0 z-20 flex h-3 w-3 items-center justify-center text-xs font-bold text-white bg-red-500 rounded-full" style="display: none;"></span>

        <!-- Bell Icon -->
        <svg class="fill-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path fill-rule="evenodd" clip-rule="evenodd" d="M10.75 2.29248C10.75 1.87827 10.4143 1.54248 10 1.54248C9.58583 1.54248 9.25004 1.87827 9.25004 2.29248V2.83613C6.08266 3.20733 3.62504 5.9004 3.62504 9.16748V14.4591H3.33337C2.91916 14.4591 2.58337 14.7949 2.58337 15.2091C2.58337 15.6234 2.91916 15.9591 3.33337 15.9591H4.37504H15.625H16.6667C17.0809 15.9591 17.4167 15.6234 17.4167 15.2091C17.4167 14.7949 17.0809 14.4591 16.6667 14.4591H16.375V9.16748C16.375 5.9004 13.9174 3.20733 10.75 2.83613V2.29248ZM14.875 14.4591V9.16748C14.875 6.47509 12.6924 4.29248 10 4.29248C7.30765 4.29248 5.12504 6.47509 5.12504 9.16748V14.4591H14.875ZM8.00004 17.7085C8.00004 18.1228 8.33583 18.4585 8.75004 18.4585H11.25C11.6643 18.4585 12 18.1228 12 17.7085C12 17.2943 11.6643 16.9585 11.25 16.9585H8.75004C8.33583 16.9585 8.00004 17.2943 8.00004 17.7085Z"
                fill="" />
        </svg>
    </button>

    <!-- Dropdown Start -->
    <div x-show="dropdownOpen"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="transform opacity-0 scale-95"
        x-transition:enter-end="transform opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="transform opacity-100 scale-100"
        x-transition:leave-end="transform opacity-0 scale-95"
        class="absolute -right-[240px] mt-[17px] flex h-[480px] w-[350px] flex-col rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-lg dark:border-gray-800 dark:bg-gray-dark sm:w-[361px] lg:right-0"
        style="display: none;">
        <!-- Dropdown Header -->
        <div class="flex items-center justify-between pb-3 mb-3 border-b border-gray-100 dark:border-gray-800">
            <h5 class="text-lg font-semibold text-gray-800 dark:text-white/90">Notification</h5>

            <button @click="closeDropdown()" class="text-gray-500 dark:text-gray-400" type="button">
                <svg class="fill-current" width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M6.21967 7.28131C5.92678 6.98841 5.92678 6.51354 6.21967 6.22065C6.51256 5.92775 6.98744 5.92775 7.28033 6.22065L11.999 10.9393L16.7176 6.22078C17.0105 5.92789 17.4854 5.92788 17.7782 6.22078C18.0711 6.51367 18.0711 6.98855 17.7782 7.28144L13.0597 12L17.7782 16.7186C18.0711 17.0115 18.0711 17.4863 17.7782 17.7792C17.4854 18.0721 17.0105 18.0721 16.7176 17.7792L11.999 13.0607L7.28033 17.7794C6.98744 18.0722 6.51256 18.0722 6.21967 17.7794C5.92678 17.4865 5.92678 17.0116 6.21967 16.7187L10.9384 12L6.21967 7.28131Z"
                        fill="" />
                </svg>
            </button>
        </div>

        <!-- Notification List (AJAX Populated) -->
        <ul class="flex flex-col h-auto overflow-y-auto custom-scrollbar relative">
            <!-- Loading Indicator -->
            <li x-show="loading" class="absolute inset-0 flex justify-center items-center bg-white/80 dark:bg-gray-900/80 z-20 h-full">
                <svg class="animate-spin h-6 w-6 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </li>

            <template x-for="notification in notifications" :key="notification.id">
                <li @click="handleItemClick(notification)">
                    <a :href="notification.data.url || '#'" class="flex gap-3 rounded-lg border-b border-gray-100 p-3 px-4.5 py-3 hover:bg-gray-100 dark:border-gray-800 dark:hover:bg-white/5">
                        <span class="relative block w-full h-10 rounded-full z-1 max-w-10">
                            <template x-if="notification.data.userImage">
                                <img :src="notification.data.userImage" alt="User" class="overflow-hidden rounded-full" />
                            </template>
                            <template x-if="!notification.data.userImage">
                                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-800">
                                    <span class="material-symbols-outlined text-gray-500" x-text="notification.data.icon || 'notifications'"></span>
                                </div>
                            </template>
                            <span
                                :class="notification.is_read ? 'bg-gray-400' : 'bg-success-500'"
                                class="absolute bottom-0 right-0 z-10 h-2.5 w-full max-w-2.5 rounded-full border-[1.5px] border-white dark:border-gray-900 transition-colors"
                            ></span>
                        </span>

                        <span class="block">
                            <span class="mb-1.5 block text-theme-sm text-gray-500 dark:text-gray-400">
                                <span class="font-medium text-gray-800 dark:text-white/90" x-text="notification.data.userName || 'Sistema'"></span>
                                <span x-text="notification.data.action || 'realizó una acción'"></span>
                                <span class="font-medium text-gray-800 dark:text-white/90" x-text="notification.data.project || notification.data.title || ''"></span>
                            </span>

                            <span class="flex items-center gap-2 text-gray-500 text-theme-xs dark:text-gray-400">
                                <span x-text="notification.data.title || 'Notificación'"></span>
                                <span class="w-1 h-1 bg-gray-400 rounded-full"></span>
                                <span x-text="notification.created_at_human"></span>
                            </span>
                        </span>
                    </a>
                </li>
            </template>

            <li x-show="!loading && notifications.length === 0" class="px-4 py-6 text-center text-gray-500">
                No tienes notificaciones
            </li>
        </ul>

        <!-- View All Button -->
        <a href="#"
           class="mt-3 flex justify-center rounded-lg border border-gray-300 bg-white p-3 text-theme-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/[0.03] dark:hover:text-gray-200"
           @click.prevent="handleViewAllClick()">
            Marcar todas como leídas
        </a>
    </div>
    <!-- Dropdown End -->
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('notificationDropdown', (initialUnreadCount) => ({
        dropdownOpen: false,
        notifying: initialUnreadCount > 0,
        unreadCount: initialUnreadCount,
        notifications: [],
        loading: false,
        pollInterval: null,
        csrfToken: '',

        init() {
            this.csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            
            // Poll for unread count every 1 second (almost real-time)
            this.pollInterval = setInterval(() => {
                this.checkUnreadCount();
            }, 1000);
        },

        checkUnreadCount() {
            fetch('/notifications/unread-count')
                .then(res => res.json())
                .then(data => {
                    const newUnread = data.unread;

                    // Si el contador de no leídas aumentó, significa que llegó una nueva
                    if (newUnread > this.unreadCount) {
                        // Mostrar Toast con SweetAlert2
                        if (typeof Swal !== 'undefined') {
                            const Toast = Swal.mixin({
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timer: 4000,
                                timerProgressBar: true,
                                didOpen: (toast) => {
                                    toast.addEventListener('mouseenter', Swal.stopTimer)
                                    toast.addEventListener('mouseleave', Swal.resumeTimer)
                                }
                            });
                            Toast.fire({
                                icon: 'info',
                                title: '¡Tienes una nueva notificación!'
                            });
                        }

                        // Si el menú desplegable está abierto, actualizamos la lista
                        if (this.dropdownOpen) {
                            this.fetchNotifications();
                        }
                    }

                    this.unreadCount = newUnread;
                    this.notifying = this.unreadCount > 0;
                })
                .catch(err => console.error('Error fetching unread count:', err));
        },

        fetchNotifications() {
            this.loading = true;
            fetch('/notifications?limit=15')
                .then(res => res.json())
                .then(data => {
                    this.notifications = data;
                })
                .catch(err => console.error('Error fetching notifications:', err))
                .finally(() => {
                    this.loading = false;
                });
        },

        toggleDropdown() {
            this.dropdownOpen = !this.dropdownOpen;
            if (this.dropdownOpen) {
                this.fetchNotifications();
            }
        },

        closeDropdown() {
            this.dropdownOpen = false;
        },

        handleItemClick(notification) {
            // Prevent marking read if already read
            if (notification.is_read) return;

            // Optimistically update UI
            notification.is_read = true;
            if (this.unreadCount > 0) {
                this.unreadCount--;
                if (this.unreadCount === 0) {
                    this.notifying = false;
                }
            }

            fetch('/notifications/' + notification.id + '/read', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken
                }
            }).catch(err => {
                console.error('Failed to mark as read', err);
                // Rollback on error
                notification.is_read = false;
                this.unreadCount++;
                this.notifying = true;
            });
        },

        handleViewAllClick() {
            fetch('/notifications/mark-all-read', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken
                }
            }).then(res => {
                if (res.ok) {
                    this.notifications.forEach(n => n.is_read = true);
                    this.unreadCount = 0;
                    this.notifying = false;
                }
            });
        }
    }));
});
</script>
