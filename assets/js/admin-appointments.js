(function () {
    'use strict';

    const doctor = document.querySelector('#admin-doctor');
    const date = document.querySelector('#admin-date');
    const time = document.querySelector('#admin-time');
    const message = document.querySelector('#admin-slot-message');

    if (!doctor || !date || !time) return;

    async function loadSlots() {
        time.innerHTML = '<option value="">Loading slots...</option>';
        message.innerHTML = '';

        if (!doctor.value || !date.value) {
            time.innerHTML = '<option value="">Choose doctor and date</option>';
            return;
        }

        try {
            const response = await fetch(
                window.ADMIN_APPOINTMENT_CONFIG.baseUrl +
                '/get-slots.php?doctor=' + encodeURIComponent(doctor.value) +
                '&date=' + encodeURIComponent(date.value)
            );
            const payload = await response.json();

            if (!response.ok || !payload.success) {
                throw new Error(payload.message || 'Unable to load slots.');
            }

            time.innerHTML = '<option value="">Choose time slot</option>';
            payload.slots.forEach(function (slot) {
                const option = document.createElement('option');
                option.value = slot;
                option.textContent = slot.slice(0, 5);
                time.appendChild(option);
            });

            if (!payload.slots.length) {
                time.innerHTML = '<option value="">No available slots</option>';
                message.innerHTML = '<div class="alert alert-warning">' +
                    (payload.message || 'No slot is available for this doctor and date.') +
                    '</div>';
            }
        } catch (error) {
            time.innerHTML = '<option value="">No available slots</option>';
            message.innerHTML = '<div class="alert alert-danger">' + error.message + '</div>';
        }
    }

    doctor.addEventListener('change', loadSlots);
    date.addEventListener('change', loadSlots);
})();
