import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('requisitionForm', (initialItems, remainingBudget, approvalThreshold) => ({
    items: initialItems.length ? initialItems : [{ description: '', specifications: '', quantity: 1, est_unit_price: '0.00' }],
    remainingBudget: Number(remainingBudget),
    approvalThreshold: Number(approvalThreshold),

    addItem() {
        this.items.push({ description: '', specifications: '', quantity: 1, est_unit_price: '0.00' });
    },

    removeItem(index) {
        if (this.items.length > 1) {
            this.items.splice(index, 1);
        }
    },

    lineTotal(item) {
        const qty = Number(item.quantity) || 0;
        const price = Number(item.est_unit_price) || 0;
        return qty * price;
    },

    get grandTotal() {
        return this.items.reduce((sum, item) => sum + this.lineTotal(item), 0);
    },

    get exceedsBudget() {
        return this.grandTotal > this.remainingBudget;
    },

    get routingTarget() {
        if (this.exceedsBudget) {
            return 'Exceeds remaining budget — cannot submit';
        }
        return this.grandTotal <= this.approvalThreshold
            ? 'Department Approver (within threshold)'
            : 'Finance Controller (above threshold)';
    },

    formatMoney(val) {
        return Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    }
}));

Alpine.data('countdown', (deadlineIso) => ({
    label: '',
    expired: false,
    timer: null,

    init() {
        this.update();
        this.timer = setInterval(() => this.update(), 1000);
    },

    destroy() {
        if (this.timer) clearInterval(this.timer);
    },

    update() {
        const diff = new Date(deadlineIso).getTime() - Date.now();
        if (diff <= 0) {
            this.expired = true;
            this.label = 'Deadline passed';
            if (this.timer) clearInterval(this.timer);
            return;
        }
        const days = Math.floor(diff / 86400000);
        const hours = Math.floor((diff % 86400000) / 3600000);
        const mins = Math.floor((diff % 3600000) / 60000);
        const secs = Math.floor((diff % 60000) / 1000);
        this.label = days > 0
            ? `${days}d ${hours}h ${mins}m`
            : `${hours}h ${mins}m ${secs}s`;
    }
}));

Alpine.start();
