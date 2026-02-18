<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport"
        content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token"
        content="{{ csrf_token() }}">
  <title>Dashboard - Event Booking System</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f5f5f5;
    }

    .navbar {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 15px 30px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }

    .navbar h1 {
      font-size: 24px;
    }

    .navbar-right {
      display: flex;
      align-items: center;
      gap: 20px;
    }

    .user-info {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .user-avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background-color: rgba(255, 255, 255, 0.3);
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: bold;
      font-size: 16px;
    }

    .logout-btn {
      background-color: rgba(255, 255, 255, 0.2);
      color: white;
      border: 1px solid rgba(255, 255, 255, 0.3);
      padding: 8px 16px;
      border-radius: 5px;
      cursor: pointer;
      font-size: 14px;
      transition: background-color 0.3s;
    }

    .logout-btn:hover {
      background-color: rgba(255, 255, 255, 0.3);
    }

    .container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 30px 20px;
    }

    .welcome-card {
      background: white;
      padding: 30px;
      border-radius: 10px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
      margin-bottom: 30px;
    }

    .welcome-card h2 {
      color: #333;
      margin-bottom: 10px;
    }

    .welcome-card p {
      color: #666;
      font-size: 16px;
    }

    .role-badge {
      display: inline-block;
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 600;
      margin-top: 10px;
      text-transform: uppercase;
    }

    .role-admin {
      background-color: #fee;
      color: #c33;
    }

    .role-organizer {
      background-color: #fef3e0;
      color: #d97706;
    }

    .role-customer {
      background-color: #e0f2fe;
      color: #0369a1;
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 20px;
      margin-bottom: 30px;
    }

    .stat-card {
      background: white;
      padding: 25px;
      border-radius: 10px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .stat-card h3 {
      color: #666;
      font-size: 14px;
      font-weight: 500;
      margin-bottom: 10px;
    }

    .stat-card .value {
      font-size: 32px;
      font-weight: bold;
      color: #667eea;
    }

    .events-section {
      background: white;
      padding: 30px;
      border-radius: 10px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .events-section h2 {
      color: #333;
      margin-bottom: 20px;
    }

    .events-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
      gap: 20px;
    }

    .event-card {
      border: 1px solid #e0e0e0;
      border-radius: 8px;
      padding: 20px;
      transition: transform 0.2s, box-shadow 0.2s;
    }

    .event-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .event-card h3 {
      color: #333;
      margin-bottom: 10px;
    }

    .event-card p {
      color: #666;
      font-size: 14px;
      margin-bottom: 8px;
    }

    .event-date {
      color: #667eea;
      font-weight: 600;
    }

    .loading,
    .empty-state {
      text-align: center;
      padding: 40px;
      color: #666;
    }
  </style>
</head>

<body>
  <nav class="navbar">
    <h1>🎫 Event Booking System</h1>
    <div class="navbar-right">
      <div class="user-info">
        <div class="user-avatar"
             id="userAvatar"></div>
        <span id="userName"></span>
      </div>
      <button class="logout-btn"
              onclick="logout()">Logout</button>
    </div>
  </nav>

  <div class="container">
    <div class="welcome-card">
      <h2 id="welcomeMessage">Welcome!</h2>
      <p id="welcomeSubtitle">Loading your information...</p>
      <div id="roleBadge"></div>
    </div>

    <div class="stats-grid"
         id="statsGrid"></div>

    <div class="events-section">
      <h2>Upcoming Events</h2>
      <div id="eventsContainer"
           class="loading">
        <p>Loading events...</p>
      </div>
    </div>
  </div>

  <script>
    const API_BASE_URL = '{{ url("/api") }}';
        let currentUser = null;

        const token = localStorage.getItem('auth_token');
        if (!token) {
            window.location.href = '{{ route("login") }}';
        }

        async function loadUserData() {
            try {
                const response = await fetch(`${API_BASE_URL}/me`, {
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'Accept': 'application/json'
                    }
                });

                if (!response.ok) {
                    throw new Error('Authentication failed');
                }

                const data = await response.json();
                currentUser = data.data;

                document.getElementById('userName').textContent = currentUser.name;
                document.getElementById('userAvatar').textContent = currentUser.name.charAt(0).toUpperCase();
                document.getElementById('welcomeMessage').textContent = `Welcome back, ${currentUser.name}!`;
                document.getElementById('welcomeSubtitle').textContent = `You are logged in as a ${currentUser.role}`;

                const roleBadge = document.getElementById('roleBadge');
                roleBadge.innerHTML = `<span class="role-badge role-${currentUser.role}">${currentUser.role}</span>`;

                loadStats();
            } catch (error) {
                console.error('Error loading user data:', error);
                localStorage.removeItem('auth_token');
                window.location.href = '{{ route("login") }}';
            }
        }

        async function loadStats() {
            const statsGrid = document.getElementById('statsGrid');

            if (currentUser.role === 'customer') {
                try {
                    const response = await fetch(`${API_BASE_URL}/bookings`, {
                        headers: {
                            'Authorization': `Bearer ${token}`,
                            'Accept': 'application/json'
                        }
                    });

                    if (response.ok) {
                        const data = await response.json();
                        const bookings = data.data;

                        statsGrid.innerHTML = `
                            <div class="stat-card">
                                <h3>Total Bookings</h3>
                                <div class="value">${bookings.length}</div>
                            </div>
                            <div class="stat-card">
                                <h3>Confirmed</h3>
                                <div class="value">${bookings.filter(b => b.status === 'confirmed').length}</div>
                            </div>
                            <div class="stat-card">
                                <h3>Pending</h3>
                                <div class="value">${bookings.filter(b => b.status === 'pending').length}</div>
                            </div>
                        `;
                    }
                } catch (error) {
                    console.error('Error loading stats:', error);
                }
            } else {
                statsGrid.style.display = 'none';
            }
        }

        async function loadEvents() {
            try {
                const response = await fetch(`${API_BASE_URL}/events`, {
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();
                const container = document.getElementById('eventsContainer');

                if (data.success && data.data.data.length > 0) {
                    container.className = 'events-grid';
                    container.innerHTML = data.data.data.map(event => `
                        <div class="event-card">
                            <h3>${event.title}</h3>
                            <p>${event.description}</p>
                            <p class="event-date">📅 ${new Date(event.event_date).toLocaleDateString()}</p>
                            <p>📍 ${event.location}</p>
                        </div>
                    `).join('');
                } else {
                    container.className = 'empty-state';
                    container.innerHTML = '<p>No events available at the moment</p>';
                }
            } catch (error) {
                console.error('Error loading events:', error);
                document.getElementById('eventsContainer').innerHTML =
                    '<div class="empty-state"><p>Error loading events. Please try again later.</p></div>';
            }
        }

        async function logout() {
            try {
                await fetch(`${API_BASE_URL}/logout`, {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'Accept': 'application/json'
                    }
                });
            } catch (error) {
                console.error('Logout error:', error);
            }

            localStorage.removeItem('auth_token');
            localStorage.removeItem('user');
            window.location.href = '{{ route("login") }}';
        }

        loadUserData();
        loadEvents();
  </script>
</body>

</html>
