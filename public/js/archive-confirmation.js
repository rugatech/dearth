const archiveButton = document.querySelector('[data-archive-open]');
const archiveModal = document.querySelector('[data-archive-modal]');
const archiveCancel = document.querySelector('[data-archive-cancel]');

archiveButton.addEventListener('click', () => archiveModal.showModal());
archiveCancel.addEventListener('click', () => archiveModal.close());
