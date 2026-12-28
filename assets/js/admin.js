// Hộp thoại xác nhận dùng chung: nút nào mở hộp thoại sẽ truyền hành động, id và câu hỏi vào đây.
(function () {
    var modal = document.getElementById('confirmModal');
    if (modal) {
        modal.addEventListener('show.bs.modal', function (ev) {
            var btn = ev.relatedTarget;
            if (!btn) return;
            var form = modal.querySelector('form');
            form.querySelector('[name="action"]').value = btn.dataset.action || '';
            form.querySelector('[name="id"]').value = btn.dataset.id || '';
            document.getElementById('confirmText').textContent = btn.dataset.text || 'Bạn chắc chắn muốn thực hiện thao tác này?';
            document.getElementById('confirmBtn').textContent = btn.dataset.label || 'Xác nhận';
        });
    }

    // Xem trước ảnh trước khi tải lên.
    document.querySelectorAll('input[type="file"][data-preview]').forEach(function (input) {
        input.addEventListener('change', function () {
            var img = document.querySelector(input.dataset.preview);
            var file = input.files && input.files[0];
            if (!img) return;
            if (!file) { img.classList.add('d-none'); return; }
            img.src = URL.createObjectURL(file);
            img.classList.remove('d-none');
        });
    });

    // Gợi ý định dạng tiền khi nhập giá (chỉ hiển thị, giá trị gửi đi vẫn là số).
    document.querySelectorAll('input[inputmode="numeric"]').forEach(function (input) {
        var fmt = new Intl.NumberFormat('vi-VN');
        var format = function () {
            var digits = input.value.replace(/\D/g, '');
            input.value = digits ? fmt.format(parseInt(digits, 10)) : '';
        };
        input.addEventListener('input', format);
        format();
    });
})();
