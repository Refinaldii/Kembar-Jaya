(function () {
    const params = new URLSearchParams(window.location.search);
    const queryApi = params.get('api');
    if (queryApi) {
        localStorage.setItem('kjf_api_base', queryApi.replace(/\/+$/, ''));
    }

    const defaultApi = 'http://127.0.0.1:8000/api';
    const savedApi = localStorage.getItem('kjf_api_base');
    const apiBase = (savedApi || defaultApi).replace(/\/+$/, '');
    const backendOrigin = apiBase.replace(/\/api$/, '');

    window.KJF_CONFIG = {
        getApiBase() {
            return (localStorage.getItem('kjf_api_base') || defaultApi).replace(/\/+$/, '');
        },
        setApiBase(url) {
            const clean = String(url || '').trim().replace(/\/+$/, '');
            if (clean) {
                localStorage.setItem('kjf_api_base', clean);
            }
        },
        getBackendOrigin() {
            return this.getApiBase().replace(/\/api$/, '');
        },
        adminUrl: backendOrigin + '/admin',
        // Isi nomor WhatsApp format internasional (contoh: 6282264608412) saat siap
        whatsappNumber: '',
    };
})();
