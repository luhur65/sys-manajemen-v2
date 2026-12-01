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

    function itemHtml(item, index) {
        var breadcrumb = item.breadcrumb
            ? '<span class="cmdk-breadcrumb">' + escapeHtml(item.breadcrumb) + '</span>'
            : '';
        return '<div class="cmdk-item" data-index="' + index + '">' +
            '<i class="' + escapeHtml(item.icon) + '"></i>' +
            '<span>' + escapeHtml(item.name) + '</span>' +
            breadcrumb +
            '</div>';
    }

    function escapeHtml(str) {
        return $('<div>').text(str || '').html();
    }

    function renderList(list, sectionTitle) {
        currentList = list;
        selectedIndex = list.length ? 0 : -1;

        if (!list.length) {
            $('#cmdkResults').html('<div id="cmdkEmpty">Menu tidak ditemukan.</div>');
            return;
        }

        var html = sectionTitle ? '<div class="cmdk-section-title">' + escapeHtml(sectionTitle) + '</div>' : '';
        list.forEach(function (item, index) {
            html += itemHtml(item, index);
        });
        $('#cmdkResults').html(html);
        updateActive();
    }

    function renderDefaultState() {
        renderList(menuIndex, 'Menu');
    }

    function updateActive() {
        $('#cmdkResults .cmdk-item').removeClass('active');
        if (selectedIndex > -1) {
            var $active = $('#cmdkResults .cmdk-item[data-index="' + selectedIndex + '"]').addClass('active');
            if ($active.length) {
                $active[0].scrollIntoView({ block: 'nearest' });
            }
        }
    }

    function filterIndex(query) {
        var terms = query.toLowerCase().split(/\s+/).filter(Boolean);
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
        renderList(filterIndex(query), null);
    });

    // Dibind langsung ke elemennya (bukan delegasi lewat document) dengan
    // alasan sama seperti di atas: $(document).unbind('keydown') di
    // halaman-halaman grid akan ikut melepas handler delegasi pada document.
    $('#cmdkInput').on('keydown', function (e) {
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
