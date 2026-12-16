(function() {
    const { Repository } = window.OCA.BrStunden.Shared.repositories;

    class HourRepository extends Repository {
        state() {
            return this.request('/api/state');
        }

        yearOverview(year) {
            return this.request('/api/years/' + this.encode(year));
        }

        saveEntry(payload) {
            return this.post('/api/entries', payload);
        }

        deleteEntry(year, month, userId) {
            const query = userId ? '?userId=' + this.encode(userId) : '';
            return this.request('/api/entries/' + this.encode(year) + '/' + this.encode(month) + query, {
                method: 'DELETE'
            });
        }

        reminderPreview() {
            return this.request('/api/reminders/preview');
        }

        saveAddress(address) {
            return this.request('/api/profile/address', {
                method: 'PUT',
                body: JSON.stringify({ address })
            });
        }

        payrollPdfUrl(year, month, userId) {
            const query = userId ? '?userId=' + this.encode(userId) : '';
            return OC.generateUrl('/apps/brstunden/api/entries/' + this.encode(year) + '/' + this.encode(month) + '/payroll.pdf') + query;
        }

    }

    window.BRStunden = window.BRStunden || {};
    window.BRStunden.repositories = window.BRStunden.repositories || {};
    window.BRStunden.repositories.HourRepository = HourRepository;
})();
