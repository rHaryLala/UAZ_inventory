document.addEventListener('DOMContentLoaded', () => {
    // --- COMMON UI --- 
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const sidebarClose = document.getElementById('sidebar-close');
    const sidebarOverlay = document.getElementById('sidebar-overlay');
    const userMenuButton = document.getElementById('user-menu-button');
    const userMenu = document.getElementById('user-menu');

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', () => {
            if (sidebar) sidebar.classList.toggle('-translate-x-full');
            if (sidebarOverlay) sidebarOverlay.classList.toggle('hidden');
        });
    }

    function closeSidebar() {
        if (sidebar) sidebar.classList.add('-translate-x-full');
        if (sidebarOverlay) sidebarOverlay.classList.add('hidden');
    }

    if (sidebarClose) sidebarClose.addEventListener('click', closeSidebar);
    if (sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebar);

    if (userMenuButton) {
        userMenuButton.addEventListener('click', (event) => {
            event.stopPropagation();
            if (userMenu) userMenu.classList.toggle('hidden');
        });
    }

    document.addEventListener('click', (event) => {
        if (userMenu && !userMenu.contains(event.target) && userMenuButton && !userMenuButton.contains(event.target)) {
            userMenu.classList.add('hidden');
        }
    });

    // --- CONFIRMATION MODAL --- 
    const confirmationModal = document.getElementById('confirmation-modal');
    if (confirmationModal) {
        const confirmBtn = confirmationModal.querySelector('#confirm-btn');
        const cancelBtn = confirmationModal.querySelector('#cancel-btn');
        const modalMessage = confirmationModal.querySelector('#modal-message');

        const showConfirmationModal = (message, onConfirm) => {
            modalMessage.textContent = message;
            confirmationModal.classList.remove('hidden');

            confirmBtn.onclick = () => {
                onConfirm();
                hideConfirmationModal();
            };
        };

        const hideConfirmationModal = () => {
            confirmationModal.classList.add('hidden');
        };

        cancelBtn.addEventListener('click', hideConfirmationModal);
        confirmationModal.addEventListener('click', (e) => { if (e.target === confirmationModal) hideConfirmationModal(); });

        // Intercepter les soumissions de formulaire et les clics de suppression
        document.body.addEventListener('submit', (e) => {
            const form = e.target;
            if (form.dataset.confirm) {
                e.preventDefault();
                showConfirmationModal(form.dataset.confirm, () => {
                    form.submit();
                });
            }
        });

        document.body.addEventListener('click', (e) => {
            const link = e.target.closest('a[data-confirm]');
            if (link) {
                e.preventDefault();
                showConfirmationModal(link.dataset.confirm, () => {
                    window.location.href = link.href;
                });
            }
        });
    }

    // --- USER MODAL --- 
    const userModal = document.getElementById('user-modal');
    if (userModal) {
        const addBtn = document.getElementById('add-user-btn');
        const cancelBtn = userModal.querySelector('#cancel-btn');
        const userEditBtns = document.querySelectorAll('.page-users .edit-btn');
        const form = document.getElementById('user-form');
        const modalTitle = userModal.querySelector('#modal-title');
        const userIdInput = userModal.querySelector('#user-id');
        const actionInput = userModal.querySelector('#action');
        const usernameInput = userModal.querySelector('#username');
        const emailInput = userModal.querySelector('#email');
        const passwordInput = userModal.querySelector('#password');
        const passwordHelp = userModal.querySelector('#password-help');
        const roleInput = userModal.querySelector('#role');
        const togglePasswordBtn = userModal.querySelector('#toggle-password');

        const openUserModal = () => { userModal.classList.remove('hidden'); userModal.classList.add('flex'); }
        const closeUserModal = () => { userModal.classList.add('hidden'); userModal.classList.remove('flex'); }

        if (addBtn) {
            addBtn.addEventListener('click', () => {
                form.reset();
                modalTitle.innerText = 'Ajouter un Utilisateur';
                form.querySelector('#submit-btn').innerText = 'Ajouter';
                actionInput.value = 'create';
                userIdInput.value = '';
                passwordInput.required = true;
                if (passwordHelp) passwordHelp.classList.add('hidden');
                form.dataset.confirm = '';
                openUserModal();
            });
        }

        userEditBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                form.reset();
                userIdInput.value = btn.dataset.id;
                usernameInput.value = btn.dataset.username;
                emailInput.value = btn.dataset.email;
                roleInput.value = btn.dataset.role;
                modalTitle.innerText = 'Modifier l\'Utilisateur';
                form.querySelector('#submit-btn').innerText = 'Modifier';
                actionInput.value = 'update';
                passwordInput.required = false;
                if (passwordHelp) passwordHelp.classList.remove('hidden');
                form.dataset.confirm = 'Êtes-vous sûr de vouloir modifier cet utilisateur ?';
                openUserModal();
            });
        });

        if (cancelBtn) cancelBtn.addEventListener('click', closeUserModal);
        userModal.addEventListener('click', (e) => { if (e.target === userModal) closeUserModal(); });

        if (togglePasswordBtn) {
            togglePasswordBtn.addEventListener('click', () => {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                // Changer l'icône
                const icon = togglePasswordBtn.querySelector('i');
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
            });
        }
    }

    // --- SERVICE MODAL --- 
    const serviceModal = document.getElementById('service-modal');
    if (serviceModal) {
        const addBtn = document.getElementById('add-service-btn');
        const cancelBtn = serviceModal.querySelector('#cancel-btn');
        const serviceEditBtns = document.querySelectorAll('.page-services .edit-btn');
        const form = document.getElementById('service-form');
        const modalTitle = serviceModal.querySelector('#modal-title');
        const serviceIdInput = serviceModal.querySelector('#service-id');
        const actionInput = serviceModal.querySelector('#action');
        const nameInput = serviceModal.querySelector('#name');
        const descriptionInput = serviceModal.querySelector('#description');
        const userIdInput = serviceModal.querySelector('#user_id');

        const openServiceModal = () => { serviceModal.classList.remove('hidden'); serviceModal.classList.add('flex'); }
        const closeServiceModal = () => { serviceModal.classList.add('hidden'); serviceModal.classList.remove('flex'); }

        if (addBtn) {
            addBtn.addEventListener('click', () => {
                form.reset();
                modalTitle.innerText = 'Ajouter un Service';
                form.querySelector('#submit-btn').innerText = 'Ajouter';
                actionInput.value = 'create';
                serviceIdInput.value = '';
                form.dataset.confirm = '';
                openServiceModal();
            });
        }

        serviceEditBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                form.reset();
                serviceIdInput.value = btn.dataset.id;
                nameInput.value = btn.dataset.name;
                descriptionInput.value = btn.dataset.description;
                userIdInput.value = btn.dataset.userId;
                modalTitle.innerText = 'Modifier le Service';
                form.querySelector('#submit-btn').innerText = 'Modifier';
                actionInput.value = 'update';
                form.dataset.confirm = 'Êtes-vous sûr de vouloir modifier ce service ?';
                openServiceModal();
            });
        });

        if (cancelBtn) cancelBtn.addEventListener('click', closeServiceModal);
        serviceModal.addEventListener('click', (e) => { if (e.target === serviceModal) closeServiceModal(); });
    }
});