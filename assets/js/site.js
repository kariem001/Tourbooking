// Tạm tính tiền ngay trên trang (chỉ để xem trước, máy chủ luôn tính lại khi đặt chỗ).
(function () {
    var root = document.querySelector('[data-price-adult]');
    if (!root) return;

    var priceAdult = parseInt(root.dataset.priceAdult, 10) || 0;
    var priceChild = parseInt(root.dataset.priceChild, 10) || 0;
    var adults = document.getElementById('adults');
    var children = document.getElementById('children');
    var total = document.getElementById('booking-total');
    var lineAdults = document.getElementById('sum-adults');
    var lineChildren = document.getElementById('sum-children');
    if (!adults || !children || !total) return;

    var fmt = new Intl.NumberFormat('vi-VN');
    var money = function (n) { return fmt.format(n) + ' đ'; };
    var clamp = function (el, fallback) {
        var min = parseInt(el.min, 10) || 0;
        var max = parseInt(el.max, 10) || 99;
        var v = parseInt(el.value, 10);
        if (isNaN(v)) v = fallback;
        return Math.min(Math.max(v, min), max);
    };

    function update() {
        var a = clamp(adults, 1);
        var c = clamp(children, 0);
        total.textContent = money(a * priceAdult + c * priceChild);
        if (lineAdults) lineAdults.textContent = a + ' × ' + money(priceAdult);
        if (lineChildren) lineChildren.textContent = c + ' × ' + money(priceChild);
    }

    // Không cho chọn nhiều khách hơn số chỗ còn lại của ngày đang chọn.
    var radios = document.querySelectorAll('input[name="departure_id"]');
    radios.forEach(function (r) {
        r.addEventListener('change', function () {
            var left = parseInt(r.dataset.left, 10);
            if (!isNaN(left) && left > 0) {
                [adults, children].forEach(function (el) {
                    if (!el.dataset.cap) el.dataset.cap = el.max; // giữ lại giới hạn gốc
                    el.max = Math.min(left, parseInt(el.dataset.cap, 10));
                });
            }
            update();
        });
    });

    adults.addEventListener('input', update);
    children.addEventListener('input', update);
    update();
})();
