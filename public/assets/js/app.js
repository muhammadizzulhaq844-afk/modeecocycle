(function () {
    'use strict';

    // Tutup otomatis pesan flash setelah 7 detik (tanpa inline script, patuh CSP).
    window.setTimeout(function () {
        if (!window.bootstrap || !window.bootstrap.Alert) {
            return;
        }
        document.querySelectorAll('.alert-dismissible').forEach(function (element) {
            var alert = window.bootstrap.Alert.getOrCreateInstance(element);
            alert.close();
        });
    }, 7000);

    // Konfirmasi aksi sensitif/destruktif pada form dengan atribut data-confirm.
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var message = form.getAttribute('data-confirm') || 'Lanjutkan tindakan ini?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // Sidebar: ciutkan di desktop, drawer di mobile/tablet.
    var sidebarToggle = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('appSidebar');
    var backdrop = document.getElementById('sidebarBackdrop');
    var desktopQuery = window.matchMedia('(min-width: 992px)');
    var collapsedKey = 'ecocycle.sidebarCollapsed';

    function readCollapsed() {
        try {
            return window.localStorage.getItem(collapsedKey) === '1';
        } catch (e) {
            return false;
        }
    }

    function saveCollapsed(collapsed) {
        try {
            window.localStorage.setItem(collapsedKey, collapsed ? '1' : '0');
        } catch (e) {
            // Abaikan bila penyimpanan lokal tidak tersedia.
        }
    }

    function syncSidebarState() {
        if (!sidebar) {
            return;
        }
        if (desktopQuery.matches) {
            document.body.classList.remove('sidebar-open');
            if (sidebarToggle) {
                sidebarToggle.setAttribute('aria-expanded', document.body.classList.contains('sidebar-collapsed') ? 'false' : 'true');
            }
        } else {
            document.body.classList.remove('sidebar-collapsed');
            if (sidebarToggle) {
                sidebarToggle.setAttribute('aria-expanded', document.body.classList.contains('sidebar-open') ? 'true' : 'false');
            }
        }
    }

    function closeDrawer() {
        document.body.classList.remove('sidebar-open');
        syncSidebarState();
    }

    if (sidebar) {
        if (desktopQuery.matches && readCollapsed()) {
            document.body.classList.add('sidebar-collapsed');
        }
        syncSidebarState();

        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function () {
                if (desktopQuery.matches) {
                    var collapsed = document.body.classList.toggle('sidebar-collapsed');
                    saveCollapsed(collapsed);
                } else {
                    document.body.classList.toggle('sidebar-open');
                }
                syncSidebarState();
            });
        }

        if (backdrop) {
            backdrop.addEventListener('click', closeDrawer);
        }
        document.querySelectorAll('[data-sidebar-close]').forEach(function (button) {
            button.addEventListener('click', closeDrawer);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeDrawer();
            }
        });

        if (typeof desktopQuery.addEventListener === 'function') {
            desktopQuery.addEventListener('change', function () {
                document.body.classList.remove('sidebar-open');
                if (desktopQuery.matches) {
                    document.body.classList.toggle('sidebar-collapsed', readCollapsed());
                } else {
                    document.body.classList.remove('sidebar-collapsed');
                }
                syncSidebarState();
            });
        }
    }

    // Saring dropdown kelas berdasarkan sekolah & sembunyikan bidang sekolah/kelas untuk admin/masyarakat.
    var roleSelect = document.getElementById('userRoleSelect');
    var schoolSelect = document.getElementById('userSchoolSelect');
    var classSelect = document.getElementById('userClassSelect');
    var schoolGroup = document.getElementById('schoolFieldGroup');
    var classGroup = document.getElementById('classFieldGroup');

    function syncUserSchoolClass() {
        if (!roleSelect || !schoolSelect || !classSelect) {
            return;
        }
        var selectedOption = roleSelect.options[roleSelect.selectedIndex];
        var roleName = selectedOption ? (selectedOption.getAttribute('data-role-name') || '') : '';
        var needsSchool = roleName === 'guru' || roleName === 'siswa';
        var needsClass = roleName === 'siswa';

        if (schoolGroup) {
            schoolGroup.classList.toggle('d-none', !needsSchool);
        }
        if (classGroup) {
            classGroup.classList.toggle('d-none', !needsClass);
        }

        if (!needsSchool) {
            schoolSelect.value = '';
        }
        if (!needsClass) {
            classSelect.value = '';
        }

        var selectedSchool = schoolSelect.value;
        Array.prototype.forEach.call(classSelect.options, function (option) {
            if (option.value === '') {
                option.hidden = false;
                return;
            }
            var optSchool = option.getAttribute('data-school-id') || '';
            var match = selectedSchool !== '' && optSchool === selectedSchool;
            option.hidden = !match;
            if (!match && option.selected) {
                classSelect.value = '';
            }
        });
    }

    if (roleSelect && schoolSelect && classSelect) {
        roleSelect.addEventListener('change', syncUserSchoolClass);
        schoolSelect.addEventListener('change', syncUserSchoolClass);
        syncUserSchoolClass();
    }

    // Pendaftaran: tampilkan sub-pilihan (Guru/Penerima) hanya saat 'Penanggulangan' dipilih.
    var penanggulanganRadio = document.getElementById('typePenanggulangan');
    var penanggulanganSub = document.getElementById('penanggulanganSubOptions');
    function syncPenanggulanganSub() {
        if (!penanggulanganRadio || !penanggulanganSub) {
            return;
        }
        penanggulanganSub.classList.toggle('d-none', !penanggulanganRadio.checked);
    }
    if (penanggulanganRadio && penanggulanganSub) {
        document.querySelectorAll('input[name="account_type"]').forEach(function (radio) {
            radio.addEventListener('change', syncPenanggulanganSub);
        });
        syncPenanggulanganSub();
    }

    // Transisi scroll-reveal lembut (dari bawah & samping) di seluruh halaman.
    var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!prefersReduced && 'IntersectionObserver' in window) {
        var revealTargets = document.querySelectorAll(
            'main section, main .eco-hero-banner, main .hero, main .card, main .admin-kpi-tile'
        );
        var filtered = [];
        revealTargets.forEach(function (el) {
            // Hindari double-animasi pada kartu di dalam kartu/modal.
            if (el.closest('.modal') || el.parentElement && el.parentElement.closest('.eco-reveal')) {
                return;
            }
            filtered.push(el);
        });

        filtered.forEach(function (el, idx) {
            el.classList.add('eco-reveal');
            if (el.matches('.eco-hero-banner, .hero')) {
                el.classList.add('eco-reveal-up');
            } else if (el.matches('.admin-kpi-tile')) {
                el.classList.add('eco-reveal-up');
                el.style.transitionDelay = ((idx % 4) * 55) + 'ms';
            } else {
                var mod = idx % 3;
                if (mod === 1) {
                    el.classList.add('eco-reveal-left');
                } else if (mod === 2) {
                    el.classList.add('eco-reveal-right');
                } else {
                    el.classList.add('eco-reveal-up');
                }
            }
        });

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -24px 0px' });

        filtered.forEach(function (el) {
            observer.observe(el);
        });
    }
})();
