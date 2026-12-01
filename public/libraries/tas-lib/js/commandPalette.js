(function () {
    var menuIndex = null; // dibangun sekali, sidebar statis selama halaman tidak reload
    var selectedIndex = -1;
    var currentList = [];

    function buildIndex() {
        var items = [];
        var seenHref = {};

        $('.main-sidebar .nav-link[href]').each(function () {
            var $a = $(this);
            var href = $a.attr('href');

            if (!href || href === '#' || href.indexOf('javascript:') === 0) {
                return;
            }
            if (seenHref[href]) {
                return;
            }
            seenHref[href] = true;

            var $clone = $a.clone();
            $clone.find('i').remove();
            var name = $clone.text().replace(/\s+/g, ' ').trim();
            if (!name) {
                return;
            }

            var iconEl = $a.find('i.nav-icon')[0];
            var icon = iconEl ? iconEl.className : 'far fa-circle';

            items.push({
                name: name,
                breadcrumb: $a.data('breadcrumb') || '',
                href: href,
                icon: icon
            });
        });

        return items;
    }

    function itemHtml(item, index, terms) {
        var breadcrumb = item.breadcrumb
            ? '<span class="cmdk-breadcrumb">' + highlightText(item.breadcrumb, terms) + '</span>'
            : '';
        return '<div class="cmdk-item" data-index="' + index + '">' +
            '<i class="' + escapeHtml(item.icon) + '"></i>' +
            '<span>' + highlightText(item.name, terms) + '</span>' +
            breadcrumb +
            '</div>';
    }

    function escapeHtml(str) {
        return $('<div>').text(str || '').html();
    }

    function escapeRegExp(str) {
        return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    // Menandai bagian teks yang cocok dengan kata kunci pencarian (kuning),
    // supaya kelihatan kenapa sebuah menu nongol di hasil pencarian.
    function highlightText(text, terms) {
        var escaped = escapeHtml(text);
        if (!terms || !terms.length) {
            return escaped;
        }
        var pattern = terms.map(escapeRegExp).join('|');
        return escaped.replace(new RegExp('(' + pattern + ')', 'gi'), '<mark class="cmdk-hl">$1</mark>');
    }

    function renderList(list, sectionTitle, terms) {
        currentList = list;
        selectedIndex = list.length ? 0 : -1;

        if (!list.length) {
            $('#cmdkResults').html('<div id="cmdkEmpty">Menu tidak ditemukan.</div>');
            updateGhost();
            return;
        }

        var html = sectionTitle ? '<div class="cmdk-section-title">' + escapeHtml(sectionTitle) + '</div>' : '';
        list.forEach(function (item, index) {
            html += itemHtml(item, index, terms);
        });
        $('#cmdkResults').html(html);
        updateActive();
    }

    function renderDefaultState() {
        renderList(menuIndex, 'Menu', null);
    }

    // Saran inline abu-abu mengikuti item yang sedang di-highlight (currentList[selectedIndex]):
    // bagian yang sudah diketik dibuat transparan (cuma jaga lebar), sisa nama menunya abu-abu.
    // Cuma tampil kalau nama menunya memang diawali teks yang diketik -- bukan karena cocok lewat
    // breadcrumb atau substring di tengah kata, soalnya saran inline cuma masuk akal untuk prefix.
    function updateGhost() {
        var typed = $('#cmdkInput').val();
        var item = currentList[selectedIndex];
        var suggestion = '';

        if (typed && item && item.name.toLowerCase().indexOf(typed.toLowerCase()) === 0) {
            suggestion = item.name.slice(typed.length);
        }

        var html = '<span class="cmdk-ghost-typed">' + escapeHtml(typed) + '</span>';
        if (suggestion) {
            html += '<span class="cmdk-ghost-suggestion">' + escapeHtml(suggestion) + '</span>';
        }
        $('#cmdkGhost').html(html);
    }

    function updateActive() {
        $('#cmdkResults .cmdk-item').removeClass('active');
        updateGhost();
        if (selectedIndex > -1) {
            var $active = $('#cmdkResults .cmdk-item[data-index="' + selectedIndex + '"]').addClass('active');
            if ($active.length) {
                $active[0].scrollIntoView({ block: 'nearest' });
            }
        }
    }

    function filterIndex(terms) {
        if (!terms.length) {
            return menuIndex;
        }
        return menuIndex.filter(function (item) {
            var haystack = (item.name + ' ' + item.breadcrumb).toLowerCase();
            return terms.every(function (term) {
                return haystack.indexOf(term) !== -1;
            });
        });
    }

    function choose(item) {
        if (!item) {
            return;
        }
        closePalette();
        window.location.href = item.href;
    }

    function openPalette() {
        if (!menuIndex) {
            menuIndex = buildIndex();
        }

        var $overlay = $('#cmdkOverlay');
        if (!$overlay.length) {
            return;
        }

        $overlay.css('display', 'flex');
        $('#cmdkInput').val('');
        renderDefaultState();

        setTimeout(function () {
            $('#cmdkInput').trigger('focus');
        }, 0);
    }

    function closePalette() {
        $('#cmdkOverlay').css('display', 'none');
    }

    function isPaletteOpen() {
        return $('#cmdkOverlay').css('display') !== 'none';
    }

    // Dipasang di window, bukan document: banyak halaman grid (mis. parameter,
    // user, roles, menu) memanggil $(document).unbind('keydown') tiap kali grid
    // selesai dimuat untuk mereset navigasi panah grid sendiri (lihat
    // setCustomBindKeys), yang otomatis melepas SEMUA handler keydown di
    // document -- termasuk punya kita. window tidak pernah disentuh unbind itu,
    // sama seperti pola setupKeyboardShortcuts() di mains.js.
    $(window).on('keydown', function (e) {
        var isK = (e.key === 'k' || e.key === 'K');
        if (isK && (e.ctrlKey || e.metaKey)) {
            e.preventDefault();
            if (isPaletteOpen()) {
                closePalette();
            } else {
                openPalette();
            }
        }
    });

    $(document).on('mousedown', '#cmdkOverlay', function (e) {
        if (e.target.id === 'cmdkOverlay') {
            closePalette();
        }
    });

    $(document).on('input', '#cmdkInput', function () {
        var query = $(this).val();
        if (!query.trim()) {
            renderDefaultState();
            return;
        }
        var terms = query.toLowerCase().split(/\s+/).filter(Boolean);
        renderList(filterIndex(terms), null, terms);
    });

    // Dibind langsung ke elemennya (bukan delegasi lewat document) dengan
    // alasan sama seperti di atas: $(document).unbind('keydown') di
    // halaman-halaman grid akan ikut melepas handler delegasi pada document.
    $('#cmdkInput').on('keydown', function (e) {
        // stopPropagation untuk SEMUA keydown di sini, bukan cuma panah/Enter/Esc:
        // halaman grid (mis. lazyLoadingGridMonolith.js) juga punya keydown handler
        // sendiri di document yang bereaksi ke huruf yang diketik (typeahead baris),
        // jadi kalau tidak ditahan di sini, mengetik kata kunci pencarian ikut
        // mengubah seleksi baris grid di belakang overlay.
        e.stopPropagation();

        if (e.key === 'Escape') {
            e.preventDefault();
            closePalette();
        } else if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (currentList.length) {
                selectedIndex = (selectedIndex + 1) % currentList.length;
                updateActive();
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (currentList.length) {
                selectedIndex = (selectedIndex - 1 + currentList.length) % currentList.length;
                updateActive();
            }
        } else if (e.key === 'Tab') {
            // Satu-satunya elemen yang bisa difokus di dalam overlay cuma input ini
            // (hasil pencarian bukan elemen form) -- tanpa ini, Tab lompat ke elemen
            // berikutnya di belakang overlay (mis. tombol/grid), bikin fokus kabur dan
            // keydown di sini jadi mati karena event-nya tidak lagi mendarat di sini.
            e.preventDefault();
        } else if (e.key === 'Enter') {
            e.preventDefault();
            choose(currentList[selectedIndex]);
        }
    });

    $(document).on('mouseenter', '#cmdkResults .cmdk-item', function () {
        selectedIndex = parseInt($(this).data('index'), 10);
        updateActive();
    });

    $(document).on('click', '#cmdkResults .cmdk-item', function () {
        var index = parseInt($(this).data('index'), 10);
        choose(currentList[index]);
    });
})();
