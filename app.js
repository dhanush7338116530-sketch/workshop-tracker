document.addEventListener('DOMContentLoaded', loadDashboard);

async function loadDashboard() {
    const res = await fetch('api/get_workshops.php');
    const data = await res.json();
    renderWorkshops(data.workshops || []);
    renderTracker(data.registrations || []);
}

function renderWorkshops(workshops) {
    const list = document.getElementById('workshop-list');
    const select = document.getElementById('workshop-select');
    list.innerHTML = '';
    select.innerHTML = '<option value="">-- Choose a Workshop --</option>';

    workshops.forEach(ws => {
        const seatsLeft = ws.capacity - ws.registered_count;
        list.innerHTML += `
            <div class="workshop-item">
                <span class="badge">${ws.category}</span>
                <h3>${ws.title}</h3>
                <p><strong>Date:</strong> ${ws.date}</p>
                <p><strong>Instructor:</strong> ${ws.instructor}</p>
                <p><strong>Seats Available:</strong> ${seatsLeft} / ${ws.capacity}</p>
            </div>
        `;
        if (seatsLeft > 0) {
            select.innerHTML += `<option value="${ws.id}">${ws.title} (${ws.date})</option>`;
        }
    });
}

function renderTracker(registrations) {
    const tbody = document.getElementById('tracker-body');
    tbody.innerHTML = '';

    if (registrations.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5">No participants registered yet.</td></tr>';
        return;
    }

    registrations.forEach(reg => {
        tbody.innerHTML += `
            <tr>
                <td>${reg.participant_name}</td>
                <td>${reg.email}</td>
                <td>${reg.workshop_title}</td>
                <td><strong>${reg.status}</strong></td>
                <td>
                    <select onchange="updateStatus('${reg.id}', this.value)">
                        <option value="Registered" ${reg.status === 'Registered' ? 'selected' : ''}>Registered</option>
                        <option value="Attended" ${reg.status === 'Attended' ? 'selected' : ''}>Attended</option>
                        <option value="Completed" ${reg.status === 'Completed' ? 'selected' : ''}>Completed</option>
                    </select>
                </td>
            </tr>
        `;
    });
}

document.getElementById('registration-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const msgEl = document.getElementById('form-message');

    const res = await fetch('api/register.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            workshop_id: document.getElementById('workshop-select').value,
            participant_name: document.getElementById('participant-name').value,
            email: document.getElementById('participant-email').value
        })
    });

    const result = await res.json();
    msgEl.textContent = result.message;
    msgEl.style.color = result.success ? 'green' : 'red';

    if (result.success) {
        document.getElementById('registration-form').reset();
        loadDashboard();
    }
});

async function updateStatus(registrationId, newStatus) {
    await fetch('api/update_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ registration_id: registrationId, status: newStatus })
    });
    loadDashboard();
}