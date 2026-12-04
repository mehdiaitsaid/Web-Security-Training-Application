/**
 * ShopLab Client-Side Interactions
 */

document.addEventListener('DOMContentLoaded', function () {
    // Populate Edit Product modal fields from button data attributes
    document.querySelectorAll('.js-edit-product').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('editId').value = btn.dataset.id || '';
            document.getElementById('editName').value = btn.dataset.name || '';
            document.getElementById('editCategory').value = btn.dataset.category || '';
            document.getElementById('editPrice').value = btn.dataset.price || '';
            document.getElementById('editStock').value = btn.dataset.stock || '0';
            document.getElementById('editDescription').value = btn.dataset.description || '';
        });
    });

    // Populate Delete Product modal fields from button data attributes
    document.querySelectorAll('.js-delete-product').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('deleteId').value = btn.dataset.id || '';
            document.getElementById('deleteName').textContent = btn.dataset.name || 'this product';
        });
    });
});
