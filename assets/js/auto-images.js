// Tự điền ảnh từ Wikipedia cho các ô đang thiếu ảnh. Ảnh bạn tải lên trong trang quản trị vẫn được ưu tiên.
(function () {
    // Từ khóa trong tên tour / điểm đến / bài viết  ->  bài Wikipedia tiếng Anh lấy ảnh.
    // Muốn thêm địa danh mới hoặc đổi ảnh thì sửa danh sách này.
    var PLACES = [
        ['hà giang', 'Mã Pí Lèng Pass'],
        ['sa pa', 'Sa Pa'],
        ['huế', 'Huế'],
        ['đà nẵng', 'Golden Bridge (Vietnam)', 'Dragon Bridge (Da Nang)', 'Da Nang', 'Hội An'],
        ['hội an', 'Hội An', 'Golden Bridge (Vietnam)'],
        ['đà lạt', 'Da Lat'],
        ['phú quốc', 'Phu Quoc']
    ];
    var FALLBACK = 'Hạ Long Bay'; // dùng khi không khớp địa danh nào
    var cache = {};

    function titlesFor(text) {
        var t = (text || '').normalize('NFC').toLowerCase();
        for (var i = 0; i < PLACES.length; i++) {
            if (t.indexOf(PLACES[i][0]) !== -1) return PLACES[i].slice(1).concat(FALLBACK);
        }
        return [FALLBACK];
    }

    function photo(title) {
        if (!cache[title]) {
            cache[title] = fetch('https://en.wikipedia.org/api/rest_v1/page/summary/' + encodeURIComponent(title))
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (data) {
                    var src = data && data.thumbnail && data.thumbnail.source;
                    // bỏ qua bản đồ, cờ, biểu tượng
                    return src && !/\.svg|map|locat|flag|emblem|seal/i.test(src.split('/').pop()) ? src : null;
                })
                .catch(function () { return null; });
        }
        return cache[title];
    }

    // Thử lần lượt từng bài cho tới khi có ảnh
    function firstPhoto(titles) {
        return titles.reduce(function (found, title) {
            return found.then(function (src) { return src || photo(title); });
        }, Promise.resolve(null));
    }

    // Ô ảnh của tour, bài viết, trang chi tiết
    document.querySelectorAll('.cover[role="img"]').forEach(function (box) {
        var label = box.getAttribute('aria-label');
        firstPhoto(titlesFor(label)).then(function (src) {
            if (!src) return;
            var img = document.createElement('img');
            img.alt = label;
            img.loading = 'lazy';
            img.src = src;
            box.insertBefore(img, box.firstChild);
            var text = box.querySelector('span');
            if (text) text.style.background = 'linear-gradient(to top, rgba(0,0,0,.7), transparent)';
        });
    });

    // Ô điểm đến
    document.querySelectorAll('.dest-tile:not([style*="background-image"])').forEach(function (tile) {
        var name = tile.querySelector('.dest-tile__name');
        firstPhoto(titlesFor(name && name.textContent)).then(function (src) {
            if (!src) return;
            tile.style.backgroundImage = 'url("' + src + '")';
            tile.classList.add('has-image');
        });
    });
})();
