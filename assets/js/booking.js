(function () {
    'use strict';

    const config = window.BOOKING_CONFIG;
    const department = document.querySelector('#department');
    const doctor = document.querySelector('#doctor');
    const date = document.querySelector('#appointment-date');
    const time = document.querySelector('#appointment-time');
    const form = document.querySelector('#booking-form');
    const result = document.querySelector('#booking-result');

    async function request(path, options = {}) {
        const response = await fetch(config.baseUrl + '/' + path, options);
        const payload = await response.json();
        if (!response.ok || !payload.success) {
            throw new Error(payload.message || 'Request failed.');
        }
        return payload;
    }

    async function loadDoctors() {
        doctor.innerHTML = '<option value="">Choose doctor</option>';
        if (!department.value) return;

        const payload = await request('get-doctors.php?department=' + encodeURIComponent(department.value));
        payload.doctors.forEach((item) => {
            const option = document.createElement('option');
            option.value = item.user_id;
            option.textContent = item.name + ' - ' + item.specialization;
            doctor.appendChild(option);
        });
        if (config.selectedDoctor) doctor.value = String(config.selectedDoctor);
    }

    async function loadSlots() {
        time.innerHTML = '<option value="">Loading slots...</option>';
        if (!doctor.value || !date.value) {
            time.innerHTML = '<option value="">Choose date and doctor</option>';
            return;
        }

        try {
            const payload = await request('get-slots.php?doctor=' + encodeURIComponent(doctor.value) + '&date=' + encodeURIComponent(date.value));
            time.innerHTML = '<option value="">Choose time slot</option>';
            payload.slots.forEach((slot) => {
                const option = document.createElement('option');
                option.value = slot;
                option.textContent = slot.slice(0, 5);
                time.appendChild(option);
            });
            if (!payload.slots.length) time.innerHTML = '<option value="">No available slots</option>';
        } catch (error) {
            time.innerHTML = '<option value="">No available slots</option>';
            result.innerHTML = '<div class="alert alert-danger">' + error.message + '</div>';
        }
    }

    department.addEventListener('change', loadDoctors);
    doctor.addEventListener('change', loadSlots);
    date.addEventListener('change', loadSlots);

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        result.innerHTML = '<div class="alert alert-info">Booking appointment...</div>';
        const formData = new FormData(form);
        try {
            const payload = await request('booking.php', { method: 'POST', body: formData });
            result.innerHTML = '<div class="alert alert-success">' + payload.message + ' <a href="../patient/my-appointments.php">View appointments</a></div>';
            form.reset();
        } catch (error) {
            result.innerHTML = '<div class="alert alert-danger">' + error.message + '</div>';
        }
    });

    loadDoctors().then(loadSlots);
})();
