window.KJF_API = {
    async request(path, options = {}) {
        const base = window.KJF_CONFIG.getApiBase();
        const token = window.KJF_STORE.getToken();
        const { responseType, ...requestOptions } = options;
        const isFormData = requestOptions.body instanceof FormData;

        const headers = {
            Accept: 'application/json',
            ...(requestOptions.body && !isFormData ? { 'Content-Type': 'application/json' } : {}),
            ...(token ? { Authorization: `Bearer ${token}` } : {}),
            ...(options.headers || {}),
        };

        let response;
        try {
            response = await fetch(`${base}${path}`, {
                ...requestOptions,
                headers,
            });
        } catch (err) {
            const error = new Error('Tidak dapat terhubung ke server. Silakan coba beberapa saat lagi.');
            error.isNetworkError = true;
            throw error;
        }

        const data = response.ok && responseType === 'blob'
            ? await response.blob()
            : await response.json().catch(() => ({}));

        if (!response.ok) {
            if (response.status === 401) {
                window.KJF_STORE.clearAuth();
            }
            let message = data.message || `Terjadi kesalahan (${response.status})`;
            if (data.errors && typeof data.errors === 'object') {
                const firstKey = Object.keys(data.errors)[0];
                if (firstKey && Array.isArray(data.errors[firstKey]) && data.errors[firstKey][0]) {
                    message = data.errors[firstKey][0];
                }
            }
            const err = new Error(message);
            err.status = response.status;
            err.errors = data.errors || null;
            throw err;
        }

        return data;
    },

    getHome() {
        return this.request('/home');
    },

    getCategories() {
        return this.request('/categories');
    },

    getProducts(params = {}) {
        const qs = new URLSearchParams();
        Object.entries(params).forEach(([k, v]) => {
            if (v !== undefined && v !== null && String(v).trim() !== '') {
                qs.set(k, v);
            }
        });
        const suffix = qs.toString() ? `?${qs.toString()}` : '';
        return this.request(`/products${suffix}`);
    },

    getProduct(id) {
        return this.request(`/products/${encodeURIComponent(id)}`);
    },

    getArticles(params = {}) {
        const qs = new URLSearchParams();
        Object.entries(params).forEach(([k, v]) => {
            if (v !== undefined && v !== null && String(v).trim() !== '') {
                qs.set(k, v);
            }
        });
        const suffix = qs.toString() ? `?${qs.toString()}` : '';
        return this.request(`/articles${suffix}`);
    },

    getArticle(slugOrId) {
        return this.request(`/articles/${encodeURIComponent(slugOrId)}`);
    },

    login(email, password) {
        return this.request('/auth/login', {
            method: 'POST',
            body: JSON.stringify({ email, password }),
        });
    },

    register(payload) {
        return this.request('/auth/register', {
            method: 'POST',
            body: JSON.stringify(payload),
        });
    },

    forgotPassword(email) {
        return this.request('/auth/forgot-password', {
            method: 'POST',
            body: JSON.stringify({ email }),
        });
    },

    resetPassword(payload) {
        return this.request('/auth/reset-password', {
            method: 'POST',
            body: JSON.stringify(payload),
        });
    },

    me() {
        return this.request('/auth/me');
    },

    getOrders(status = '') {
        const suffix = status ? `?status=${encodeURIComponent(status)}` : '';
        return this.request(`/orders${suffix}`);
    },

    getOrder(id) {
        return this.request(`/orders/${encodeURIComponent(id)}`);
    },

    createOrder(payload) {
        return this.request('/orders', {
            method: 'POST',
            body: JSON.stringify(payload),
        });
    },

    confirmPayment(id) {
        return this.request(`/orders/${encodeURIComponent(id)}/confirm-payment`, {
            method: 'POST',
        });
    },

    uploadPaymentProof(id, file) {
        const body = new FormData();
        body.append('payment_proof', file);
        return this.request(`/orders/${encodeURIComponent(id)}/payment-proof`, {
            method: 'POST',
            body,
        });
    },

    getPaymentProof(id) {
        return this.request(`/orders/${encodeURIComponent(id)}/payment-proof`, {
            responseType: 'blob',
        });
    },
};
