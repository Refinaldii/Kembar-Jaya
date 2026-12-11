window.KJF_STORE = {
    CART_KEY: 'kjf_cart_v1',
    TOKEN_KEY: 'kjf_token_v1',
    USER_KEY: 'kjf_user_v1',

    getCart() {
        try {
            const raw = localStorage.getItem(this.CART_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch {
            return [];
        }
    },

    saveCart(items) {
        localStorage.setItem(this.CART_KEY, JSON.stringify(items));
        this.notifyChange();
    },

    addToCart(product, quantity = 1) {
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
        let cart = this.getCart();
        const qty = parseInt(quantity, 10) || 0;
        if (qty <= 0) {
            cart = cart.filter((item) => item.product_id !== productId);
        } else {
            cart = cart.map((item) => {
                if (item.product_id !== productId) return item;
                const maxStock = item.stock > 0 ? item.stock : qty;
                return { ...item, quantity: Math.min(qty, maxStock) };
            });
        }
        this.saveCart(cart);
        return cart;
    },

    removeFromCart(productId) {
        const cart = this.getCart().filter((item) => item.product_id !== productId);
        this.saveCart(cart);
        return cart;
    },

    clearCart() {
        localStorage.removeItem(this.CART_KEY);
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
        localStorage.setItem(this.TOKEN_KEY, token);
        localStorage.setItem(this.USER_KEY, JSON.stringify(user));
        this.notifyChange();
    },

    clearAuth() {
        localStorage.removeItem(this.TOKEN_KEY);
        localStorage.removeItem(this.USER_KEY);
        this.notifyChange();
    },

    notifyChange() {
        window.dispatchEvent(new CustomEvent('kjf:state-changed'));
    },
};
