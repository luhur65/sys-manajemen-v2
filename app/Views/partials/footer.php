    <footer class="main-footer">
        <strong>Design &copy; by <a href="#">IT PUSAT</a>.</strong>
    </footer>
    </div>
    <!-- ./wrapper -->

    <?php
    // ── Lock screen ────────────────────────────────────────────────────────
    // DIMATIKAN untuk sesi yang lahir dari SSO. Lock screen membuka kuncinya
    // dengan password `tbluser`, sementara pengguna SSO tidak pernah memakai —
    // dan umumnya tidak tahu — password itu: yang ia pakai masuk adalah
    // kredensial di dashboard SSO. Layar terkunci karena itu bukan pengaman
    // baginya melainkan jalan buntu, sampai jatah percobaannya habis dan ia
    // dipaksa logout.
    //
    // Cukup dengan tidak merender overlay-nya: lockscreen.js berhenti di awal
    // saat #lockscreen-overlay tidak ada, jadi timer idle, BroadcastChannel,
    // dan seluruh mekanismenya ikut mati — tidak ada sisa yang berjalan.
    //
    // Sesi login lokal tidak terpengaruh sama sekali dan tetap terkunci
    // seperti biasa.
    $lockSso      = config(\Config\Sso::class);
    $lockFromSso  = (bool) session()->get(SESSION_NAME . 'sso_login');
    $lockPassword = $lockSso->passwordLoginEnabled;
    $lockSsoExit  = $lockSso->enabled && trim($lockSso->dashboardUrl) !== '' && ! $lockPassword;
    $lockEnabled  = session()->has(SESSION_NAME . 'logged_in') && ! $lockFromSso;
    ?>

    <?php if ($lockEnabled): ?>
    <!-- Lockscreen Overlay -->
    <div id="lockscreen-overlay" style="display:none; position:fixed; inset:0; z-index:10050; background:rgba(0,0,0,0.7); backdrop-filter:blur(5px); align-items:center; justify-content:center;">
        <div class="card shadow-lg" style="width: 95%; max-width: 400px;">
            <div class="card-header bg-primary">
                <h3 class="card-title"><i class="fas fa-lock"></i> LOCK SCREEN</h3>
            </div>
            <div class="card-body">
                <p class="text-sm">
                    Layar dikunci karena tidak ada aktivitas selama 15 menit.
                    <?= $lockPassword ? 'Masukkan password untuk melanjutkan.' : 'Buka kunci lewat SSO untuk melanjutkan.' ?>
                </p>
                <form id="lockscreen-form">
                    <div class="form-group">
                        <label>Username</label>
                        <div class="input-group">
                            <input type="text" class="form-control" value="<?= esc(session()->get(SESSION_NAME . 'userid'), 'attr') ?>" readonly>
                            <div class="input-group-append">
                                <div class="input-group-text"><span class="fas fa-user"></span></div>
                            </div>
                        </div>
                    </div>
                    <?php if ($lockPassword): ?>
                    <div class="form-group">
                        <label>Password</label>
                        <div class="input-group">
                            <input type="password" id="lockscreen-password" class="form-control" autocomplete="current-password" required>
                            <div class="input-group-append" style="cursor: pointer;" onclick="toggleLockscreenPassword()">
                                <div class="input-group-text"><span id="lockscreen-eye" class="fas fa-eye"></span></div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Sengaja di luar grup password: lockscreen.js menulis pesan
                         ke sini juga untuk jalur biometrik dan rate limit, jadi
                         elemennya harus tetap ada walau form passwordnya hilang. -->
                    <p id="lockscreen-error" class="text-danger text-sm font-weight-bold mt-2" style="display:none;"></p>

                    <?php if ($lockPassword): ?>
                    <button type="submit" id="lockscreen-btn" class="btn btn-primary btn-block mt-2">BUKA KUNCI</button>
                    <?php endif; ?>

                    <button type="button" id="lockscreen-biometric-btn" class="btn btn-outline-dark btn-block mt-2" style="display:none;" onclick="triggerLockscreenBiometric()">
                        <i class="fas fa-fingerprint"></i> Quick Login
                    </button>

                    <?php if ($lockSsoExit): ?>
                    <a href="<?= base_url('sso/login') ?>" class="btn btn-outline-primary btn-block mt-2">
                        <i class="fas fa-id-badge"></i> Buka Kunci lewat SSO
                    </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (session()->has(SESSION_NAME . 'logged_in')): ?>
    <!-- Command Palette (Ctrl+K) -->
    <style>
        #cmdkOverlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 10060;
            background: rgba(0, 0, 0, .5);
            align-items: flex-start;
            justify-content: center;
            padding-top: 10vh;
        }
        #cmdkBox {
            width: 95%;
            max-width: 640px;
            max-height: 70vh;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 10px 40px rgba(0,0,0,.25);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        body.dark-mode #cmdkBox {
            background: #343a40;
            color: #e9ecef;
        }
        #cmdkInputWrap {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            border-bottom: 1px solid #dee2e6;
            flex: 0 0 auto;
        }
        body.dark-mode #cmdkInputWrap {
            border-bottom-color: #495057;
        }
        #cmdkInputBox {
            position: relative;
            flex: 1 1 auto;
            margin-left: 10px;
        }
        /* Lapisan "ghost" di belakang input: bagian yang sudah diketik dibuat
           transparan (cuma buat jaga lebar biar sejajar dengan kursor), sisanya
           (saran dari menu yang lagi di-highlight) ditampilkan abu-abu. */
        #cmdkGhost {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            font-size: 16px;
            white-space: pre;
            overflow: hidden;
            pointer-events: none;
        }
        #cmdkGhost .cmdk-ghost-typed {
            color: transparent;
        }
        #cmdkGhost .cmdk-ghost-suggestion {
            color: #adb5bd;
        }
        body.dark-mode #cmdkGhost .cmdk-ghost-suggestion {
            color: #868e96;
        }
        #cmdkInput {
            position: relative;
            border: 0;
            outline: none;
            width: 100%;
            font-size: 16px;
            background: transparent;
            color: inherit;
        }
        #cmdkEsc {
            font-size: 11px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            padding: 1px 6px;
            color: #6c757d;
        }
        #cmdkResults {
            overflow-y: auto;
            flex: 1 1 auto;
        }
        #cmdkResults .cmdk-section-title {
            font-size: 11px;
            text-transform: uppercase;
            color: #6c757d;
            padding: 10px 16px 4px;
        }
        #cmdkResults .cmdk-item {
            display: flex;
            align-items: center;
            padding: 10px 16px;
            cursor: pointer;
            gap: 10px;
        }
        #cmdkResults .cmdk-item.active {
            background: #007bff;
            color: #fff;
        }
        #cmdkResults .cmdk-item.active .cmdk-breadcrumb {
            color: rgba(255,255,255,.75);
        }
        #cmdkResults .cmdk-item i {
            width: 16px;
            text-align: center;
            color: #6c757d;
        }
        #cmdkResults .cmdk-item.active i {
            color: #fff;
        }
        .cmdk-breadcrumb {
            font-size: 12px;
            color: #6c757d;
            margin-left: 6px;
        }
        #cmdkResults mark.cmdk-hl {
            background: #ffe066;
            color: #212529;
            padding: 0;
            border-radius: 2px;
        }
        #cmdkEmpty {
            padding: 24px 16px;
            text-align: center;
            color: #6c757d;
            font-size: 13px;
        }
        #cmdkFooter {
            flex: 0 0 auto;
            border-top: 1px solid #dee2e6;
            padding: 8px 16px;
            font-size: 12px;
            color: #6c757d;
            display: flex;
            gap: 16px;
        }
        body.dark-mode #cmdkFooter {
            border-top-color: #495057;
        }
        #cmdkFooter kbd {
            background: #e9ecef;
            border-radius: 3px;
            padding: 1px 5px;
            color: #495057;
        }
    </style>
    <div id="cmdkOverlay">
        <div id="cmdkBox">
            <div id="cmdkInputWrap">
                <i class="fas fa-search"></i>
                <div id="cmdkInputBox">
                    <div id="cmdkGhost" aria-hidden="true"></div>
                    <input id="cmdkInput" type="text" placeholder="Cari menu..." autocomplete="off">
                </div>
                <span id="cmdkEsc">Esc</span>
            </div>
            <div id="cmdkResults"></div>
            <div id="cmdkFooter">
                <span><kbd>&uarr;</kbd><kbd>&darr;</kbd> pilih</span>
                <span><kbd>&crarr;</kbd> buka</span>
                <span><kbd>Esc</kbd> tutup</span>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Bootstrap 4 -->
    <script src="<?= asset('libraries/adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>

    <!-- daterangepicker -->
    <script src="<?= asset('libraries/adminlte/plugins/moment/2.30.1/moment.min.js') ?>"></script>
    <script src="<?= asset('libraries/adminlte/plugins/daterangepicker/daterangepicker.js') ?>"></script>

    <!-- overlayScrollbars -->
    <script src="<?= asset('libraries/adminlte/plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js') ?>"></script>

    <!-- AdminLTE App (Using adminlte.js from Trucking) -->
    <script src="<?= asset('libraries/adminlte/dist/js/adminlte.js') ?>"></script>

    <!-- Select2 -->
    <script src="<?= asset('libraries/adminlte/plugins/select2/4.1.0/js/select2.full.min.js') ?>"></script>

    <!-- AutoNumeric -->
    <script src="<?= asset('libraries/autonumeric/4.10.10/autoNumeric.min.js') ?>"></script>

    <!-- Inputmask -->
    <script src="<?= asset('libraries/inputmask/5.0.10/jquery.inputmask.min.js') ?>"></script>

    <!-- Nestable2 -->
    <script src="<?= asset('libraries/nestable2/1.6.0/js/jquery.nestable.min.js') ?>"></script>

    <!-- Highlight -->
    <script src="<?= asset('libraries/highlight/highlight.js') ?>"></script>

    <!-- Polyfill Object.hasOwn untuk browser lawas (Chrome/Edge < 93, Firefox < 92, Safari < 15.4).
         jqGrid 590 memanggil Object.hasOwn langsung di grid.base.js (pengecekan STRIP_KEYS saat
         cleanData aktif, jalan tiap kali grid memuat data) -- tanpa ini browser lama gagal dengan
         "Object.hasOwn is not a function" lalu error susulan di tempat yang memakai hasil fungsi itu. -->
    <script>
        if (!Object.hasOwn) {
            console.error(new Error("ERROR KARENA USER MENGGUNAKAN CHROME/EDGE < 93, Firefox < 92, Safari < 15.4"));
            Object.defineProperty(Object, 'hasOwn', {
                value: function (object, property) {
                    if (object == null) {
                        throw new TypeError('Cannot convert undefined or null to object');
                    }
                    return Object.prototype.hasOwnProperty.call(Object(object), property);
                },
                configurable: true,
                writable: true
            });
        }
    </script>

    <!-- JQGrid 570 (From Trucking) -->
    <script src="<?= asset('libraries/jqgrid/590/js/i18n/grid.locale-en.js') ?>" type="text/javascript"></script>
    <script src="<?= asset('libraries/jqgrid/590/js/jquery.jqGrid.min.js') ?>" type="text/javascript"></script>

    <!-- TAS Libraries -->
    <script src="<?= asset('libraries/tas-lib/js/mains.js') ?>"></script>
    <?php if (session()->has(SESSION_NAME . 'logged_in')): ?>
    <script src="<?= asset('libraries/tas-lib/js/commandPalette.js') ?>"></script>
    <?php endif; ?>
    <script src="<?= asset('libraries/tas-lib/js/lazyLoadingGridMonolith.js') ?>"></script>
    <script src="<?= asset('libraries/tas-lib/js/lazyLoadingGridHelper.js') ?>"></script>
    <!-- <script src="<?= asset('libraries/tas-lib/js/lookup-columns.js') ?>"></script> -->
    <script src="<?= asset('libraries/tas-lib/js/pager.js') ?>"></script>
    <script src="<?= asset('libraries/tas-lib/js/MonthPicker.min.js') ?>"></script>
    <script src="<?= asset('libraries/tas-lib/js/YearPicker.js') ?>"></script>
    <script src="<?= asset('libraries/tas-lib/js/GridPreferenceManager.js') ?>"></script>
    <script src="<?= asset('libraries/tas-lib/js/ColumnSettingsManager.js') ?>"></script>
    <script src="<?= asset('libraries/tas-lib/js/GridAutoInjector.js') ?>"></script>
    <script src="<?= asset('libraries/tas-lib/js/GridAutoHeight.js') ?>"></script>
    <script src="<?= asset('libraries/tas-lib/js/GridLiveResize.js') ?>"></script>
    <script src="<?= asset('libraries/tas-lib/js/GridHeaderFit.js') ?>"></script>
    
    <?php if (session()->has(SESSION_NAME . 'logged_in')): ?>
    <script src="<?= asset('libraries/tas-lib/js/webauthn.js') ?>"></script>
    <?php endif; ?>

    <?php if ($lockEnabled): ?>
    <script>
        // Simpan userid secara lokal untuk keperluan auto-relogin lockscreen jika sesi server expire.
        // Key diberi prefix 'sysmodern_' -- HARUS SAMA dengan APP_NS di lockscreen.js --
        // karena localStorage di-scope per-origin browser, bukan per-folder/path. Tanpa prefix,
        // proyek CI4 lain (mis. emkl-approval-sby-ci4) yang kebetulan diakses dari origin sama
        // akan saling menimpa key ini.
        // Konteks string JavaScript, bukan HTML: dipasang lewat json_encode supaya
        // literalnya utuh tanpa penjepitan kutip manual.
        localStorage.setItem('sysmodern_lockscreen_userid', <?= json_encode((string) session()->get(SESSION_NAME . 'userid'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>);
    </script>
    <script src="<?= asset('libraries/tas-lib/js/lockscreen.js') ?>"></script>
    <?php endif; ?>

    <script>
        $(document).ready(function() {
            // Sembunyikan loader utama saat dokumen siap
            $('#loader').addClass('d-none');
            $('.loader').addClass('d-none');

            // --- Sidebar events from Trucking ---
            $(document).on('collapsed.lte.pushmenu', () => {
                $('body').removeClass('sidebar-open')
            })

            $(document).on('shown.lte.pushmenu', () => {
                $('body').addClass('sidebar-open')
            })

            // --- Sidebar auto-close on click outside ---
            $(document).on('click', function(e) {
                const $body = $('body');
                // Jika sidebar sedang TERBUKA (class sidebar-collapse TIDAK ada)
                if (!$body.hasClass('sidebar-collapse')) {
                    // Dan yang diklik bukan bagian dari sidebar atau tombol toggle
                    if (!$(e.target).closest('.main-sidebar').length && !$(e.target).closest('#sidebarButton').length) {
                        $('[data-widget="pushmenu"]').PushMenu('collapse');
                    }
                }
            });

            // --- Theme Toggle Logic ---
            const $body = $('body');
            const $btn = $('#toggle-dark');
            const $theme = $('#jquery-theme');
            const $nav = $('nav.main-header');

            function applyDarkMode() {
                $theme.attr('href', '<?= asset('libraries/jquery-ui/darkhive/1.14.2/jquery-ui.min.css') ?>');
                localStorage.setItem('theme', 'dark');
                $('html').addClass('dark-mode');
                $body.addClass('dark-mode');
                $nav.addClass('navbar-dark').removeClass('navbar-white navbar-light');
                $btn.find('i').removeClass('fa-moon').addClass('fa-sun');
            }

            function applyLightMode() {
                $theme.attr('href', '<?= asset('libraries/jquery-ui/cupertino/1.14.2/jquery-ui.min.css') ?>');
                localStorage.setItem('theme', 'light');
                $('html').removeClass('dark-mode');
                $body.removeClass('dark-mode');
                $nav.removeClass('navbar-dark').addClass('navbar-white navbar-light');
                $btn.find('i').removeClass('fa-sun').addClass('fa-moon');
            }

            // Initial Theme Load
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'dark') {
                applyDarkMode();
            } else {
                applyLightMode();
            }

            $btn.on('click', function() {
                if ($body.hasClass('dark-mode')) {
                    applyLightMode();
                } else {
                    applyDarkMode();
                }
            });
        });
    </script>
    </body>

    </html>