function openSideNav() {
    const sideNav = document.getElementById("sidenav");
    if (sideNav) {
        sideNav.style.display = 'flex';
    }
}

function closeSideNav() {
    const sideNav = document.getElementById("sidenav");
    if (sideNav) {
        sideNav.style.display = 'none';
    }
}

function closeUpdateModal() {
    const updateModal = document.getElementById('updateModal');
    if (updateModal) {
        updateModal.style.display = 'none';
        updateModal.classList.remove('show');
        document.body.classList.remove('modal-open');
    }
}