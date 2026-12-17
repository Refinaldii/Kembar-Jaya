window.KJF_STORE = {
    CART_KEY: 'kjf_cart_v1',
    TOKEN_KEY: 'kjf_token_v1',
    USER_KEY: 'kjf_user_v1',

    isLoggedIn() {
        const user = this.getUser();
        return Boolean(this.getToken() && user && user.id);
    },

    getCartStorageKey() {
        const user = this.getUser();
        if (!this.getToken() || !user || !user.id) {
            return null;
        }
        return `${this.CART_KEY}_user_${user.id}`;
    },

    getCart() {
        const key = this.getCartStorageKey();
        if (!key) {
            return [];
        }
        try {
            const raw = localStorage.getItem(key);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch {
            return [];
        }
    },

    saveCart(items) {
        const key = this.getCartStorageKey();
        if (!key) {
            return;
        }
        localStorage.setItem(key, JSON.stringify(items));
        this.notifyChange();
    },

    addToCart(product, quantity = 1) {
        if (!this.isLoggedIn()) {
            throw new Error('Silakan login terlebih dahulu untuk menambahkan produk ke keranjang.');
        }

        const qty = Math.max(1, parseInt(quantity, 10) || 1);
        const stock = parseInt(product.stock, 10) || 0;
        if (stock <= 0) {
            throw new Error(`Stok "${product.name}" sedang habis.`);
        }

        const cart = this.getCart();
        const existing = cart.find((item) => item.product_id === product.id);
        const nextQty = (existing ? existing.quantity : 0) + qty;

        if (nextQty > stock) {
            throw new Error(`Jumlah melebihi stok tersedia (${stock} unit).`);
        }

        if (existing) {
            existing.quantity = nextQty;
            existing.price = Number(product.price);
            existing.stock = stock;
            existing.name = product.name;
            existing.image_url = product.image_url || null;
        } else {
            cart.push({
                product_id: product.id,
                name: product.name,
                category: product.category ? product.category.name : 'Umum',
                price: Number(product.price),
                stock,
                image_url: product.image_url || null,
                quantity: qty,
            });
        }

        this.saveCart(cart);
        return cart;
    },

    updateCartQty(productId, quantity) {
        if (!this.isLoggedIn()) {
            return [];
        }
        let cart = this.getCart();
        const qty = parseInt(quantity, 10) || 0;
        if (qty <= 0) {
            cart = cart.filter((item) => item.product_id !== productId);
        } else {
            cart = cart.map((item) => {
                if (item.product_id !== productId) return item;
                if ((parseInt(item.stock, 10) || 0) <= 0) return item;
                return { ...item, quantity: Math.min(qty, item.stock) };
            });
        }
        this.saveCart(cart);
        return cart;
    },

    removeFromCart(productId) {
        if (!this.isLoggedIn()) {
            return [];
        }
        const cart = this.getCart().filter((item) => item.product_id !== productId);
        this.saveCart(cart);
        return cart;
    },

    clearCart() {
        const key = this.getCartStorageKey();
        if (key) {
            localStorage.removeItem(key);
        }
        this.notifyChange();
    },

    getCartCount() {
        return this.getCart().reduce((sum, item) => sum + (parseInt(item.quantity, 10) || 0), 0);
    },

    getCartTotal() {
        return this.getCart().reduce((sum, item) => sum + Number(item.price) * (parseInt(item.quantity, 10) || 0), 0);
    },

    getToken() {
        return localStorage.getItem(this.TOKEN_KEY) || '';
    },

    getUser() {
        try {
            const raw = localStorage.getItem(this.USER_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch {
            return null;
        }
    },

    setAuth(token, user) {
        localStorage.removeItem(this.CART_KEY);
        localStorage.setItem(this.TOKEN_KEY, token);
        localStorage.setItem(this.USER_KEY, JSON.stringify(user));
        this.notifyChange();
    },

    clearAuth() {
        localStorage.removeItem(this.TOKEN_KEY);
        localStorage.removeItem(this.USER_KEY);
        localStorage.removeItem(this.CART_KEY);
        this.notifyChange();
    },

    notifyChange() {
        window.dispatchEvent(new CustomEvent('kjf:state-changed'));
    },
};
