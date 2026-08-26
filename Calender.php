<?php
// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "calendar_app";

// Create connection
$conn = new mysqli($servername, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if not exists
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
if ($conn->query($sql) === TRUE) {
    $conn->select_db($dbname);
    
    $sql = "CREATE TABLE IF NOT EXISTS events (
        id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        start_date DATE NOT NULL,
        end_date DATE,
        description TEXT,
        color VARCHAR(7) DEFAULT '#4CAF50',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->query($sql);
}

// Handle AJAX requests
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    
    switch ($action) {
        case 'get_events':
            $month = isset($_GET['month']) ? intval($_GET['month']) : date('n') - 1;
            $year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
            
            $startDate = $year . '-' . str_pad($month + 1, 2, '0', STR_PAD_LEFT) . '-01';
            $endDate = $year . '-' . str_pad($month + 1, 2, '0', STR_PAD_LEFT) . '-' . date('t', strtotime($startDate));
            
            $sql = "SELECT * FROM events WHERE 
                    start_date <= '$endDate' AND end_date >= '$startDate'
                    ORDER BY start_date ASC";
            
            $result = $conn->query($sql);
            $events = [];
            
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $events[] = $row;
                }
            }
            
            header('Content-Type: application/json');
            echo json_encode($events);
            $conn->close();
            exit;
            break;
            
        case 'get_event':
            $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
            
            $sql = "SELECT * FROM events WHERE id = $id";
            $result = $conn->query($sql);
            
            header('Content-Type: application/json');
            if ($result && $result->num_rows > 0) {
                echo json_encode($result->fetch_assoc());
            } else {
                echo json_encode(['error' => 'Event tidak ditemukan']);
            }
            $conn->close();
            exit;
            break;
            
        case 'add_event':
            $title = isset($_POST['title']) ? $conn->real_escape_string($_POST['title']) : '';
            $description = isset($_POST['description']) ? $conn->real_escape_string($_POST['description']) : '';
            $color = isset($_POST['color']) ? $conn->real_escape_string($_POST['color']) : '#4CAF50';
            $start_date = isset($_POST['start_date']) ? $conn->real_escape_string($_POST['start_date']) : '';
            $end_date = isset($_POST['end_date']) ? $conn->real_escape_string($_POST['end_date']) : '';
            
            $sql = "INSERT INTO events (title, start_date, end_date, description, color) 
                    VALUES ('$title', '$start_date', '$end_date', '$description', '$color')";
            
            header('Content-Type: application/json');
            if ($conn->query($sql)) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['error' => $conn->error]);
            }
            $conn->close();
            exit;
            break;
            
        case 'update_event':
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            $title = isset($_POST['title']) ? $conn->real_escape_string($_POST['title']) : '';
            $description = isset($_POST['description']) ? $conn->real_escape_string($_POST['description']) : '';
            $color = isset($_POST['color']) ? $conn->real_escape_string($_POST['color']) : '#4CAF50';
            $start_date = isset($_POST['start_date']) ? $conn->real_escape_string($_POST['start_date']) : '';
            $end_date = isset($_POST['end_date']) ? $conn->real_escape_string($_POST['end_date']) : '';
            
            $sql = "UPDATE events SET 
                    title = '$title', 
                    start_date = '$start_date', 
                    end_date = '$end_date',
                    description = '$description', 
                    color = '$color' 
                    WHERE id = $id";
            
            header('Content-Type: application/json');
            if ($conn->query($sql)) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['error' => $conn->error]);
            }
            $conn->close();
            exit;
            break;
            
        case 'delete_event':
            $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
            
            $sql = "DELETE FROM events WHERE id = $id";
            header('Content-Type: application/json');
            if ($conn->query($sql)) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['error' => $conn->error]);
            }
            $conn->close();
            exit;
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kalender Interaktif</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            width: 100%;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
            margin: 20px 0;
        }

        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .calendar-title {
            font-size: 28px;
            font-weight: 700;
            color: #2d3748;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .calendar-title span {
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .nav-controls {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .nav-btn {
            background: white;
            border: 2px solid #e2e8f0;
            padding: 10px 20px;
            border-radius: 12px;
            cursor: pointer;
            font-size: 18px;
            font-weight: 600;
            color: #4a5568;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-btn:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .nav-btn:active {
            transform: translateY(0);
        }

        .month-year {
            font-size: 24px;
            font-weight: 700;
            color: #2d3748;
            min-width: 200px;
            text-align: center;
        }

        .add-event-btn {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .add-event-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }

        .calendar-wrapper {
            position: relative;
            margin-bottom: 30px;
            overflow-x: auto;
        }

        .calendar-grid {
            display: flex;
            flex-direction: column;
            gap: 4px;
            position: relative;
        }

        .calendar-week {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 4px;
            position: relative;
        }

        .calendar-week .week-events-layer {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 5;
            overflow: visible;
        }

        .day-name {
            text-align: center;
            font-weight: 700;
            color: #4a5568;
            padding: 12px 0;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
            background: #f7fafc;
            border-radius: 8px;
            grid-column: span 1;
            position: relative;
            z-index: 20;
        }

        .day-cell {
            background: white;
            border-radius: 8px;
            padding: 8px 8px 4px 8px;
            min-height: 100px;
            border: 2px solid #e2e8f0;
            transition: all 0.3s ease;
            position: relative;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            z-index: 1;
        }

        .day-cell:hover {
            border-color: #667eea;
            transform: scale(1.02);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.15);
            z-index: 2;
        }

        .day-cell.other-month {
            background: #f7fafc;
            color: #a0aec0;
        }

        .day-cell.today {
            border-color: #667eea;
            background: #ebf4ff;
        }

        .day-number {
            font-weight: 700;
            font-size: 16px;
            color: #2d3748;
            margin-bottom: 6px;
            flex-shrink: 0;
            position: relative;
            z-index: 10;
            background: transparent;
            padding: 2px 4px;
            border-radius: 4px;
            display: inline-block;
            width: fit-content;
        }

        .day-cell.other-month .day-number {
            color: #a0aec0;
        }

        .day-cell.today .day-number {
            color: #667eea;
            background: rgba(102, 126, 234, 0.15);
        }

        /* Event bars inside week layer */
        .event-bar {
            position: absolute;
            pointer-events: auto;
            cursor: pointer;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 24px;
            transition: all 0.2s ease;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
            padding: 0 6px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            opacity: 0.85;
            z-index: 5;
        }

        .event-bar:hover {
            transform: scale(1.03);
            box-shadow: 0 4px 12px rgba(0,0,0,0.25);
            z-index: 20;
            opacity: 1;
        }

        .event-bar .event-label {
            font-size: 10px;
            font-weight: 700;
            color: white;
            text-shadow: 0 1px 3px rgba(0,0,0,0.3);
            letter-spacing: 0.3px;
            z-index: 1;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            width: 100%;
            text-align: center;
            padding: 0 2px;
        }

        /* Events List */
        .events-list-section {
            margin-top: 30px;
            padding-top: 30px;
            border-top: 2px solid #e2e8f0;
        }

        .events-list-title {
            font-size: 20px;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .events-list {
            display: grid;
            gap: 12px;
        }

        .event-card {
            background: white;
            padding: 15px 20px;
            border-radius: 12px;
            border-left: 5px solid #4CAF50;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .event-card:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .event-card-info {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .event-card-title {
            font-weight: 700;
            color: #2d3748;
            font-size: 16px;
        }

        .event-card-date {
            font-size: 14px;
            color: #718096;
        }

        .no-events {
            text-align: center;
            padding: 40px;
            color: #a0aec0;
            font-size: 16px;
        }

        /* Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            animation: fadeIn 0.3s ease;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal {
            background: white;
            border-radius: 20px;
            padding: 30px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            animation: slideUp 0.3s ease;
            position: relative;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .modal-title {
            font-size: 24px;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .date-inputs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .modal-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            justify-content: flex-end;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-danger {
            background: #fc8181;
            color: white;
        }

        .btn-danger:hover {
            background: #f56565;
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(245, 101, 101, 0.4);
        }

        .btn-secondary {
            background: #e2e8f0;
            color: #4a5568;
        }

        .btn-secondary:hover {
            background: #cbd5e0;
        }

        .color-picker {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .color-option {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 3px solid transparent;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .color-option:hover {
            transform: scale(1.1);
        }

        .color-option.selected {
            border-color: #2d3748;
            transform: scale(1.1);
        }

        .detail-modal .modal {
            max-width: 500px;
        }

        .detail-title {
            font-size: 22px;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 10px;
        }

        .detail-description {
            color: #4a5568;
            line-height: 1.6;
            margin: 15px 0;
            padding: 15px;
            background: #f7fafc;
            border-radius: 10px;
        }

        .detail-date {
            color: #718096;
            font-size: 14px;
            margin-bottom: 10px;
        }

        .detail-type {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 15px;
        }

        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }

            .calendar-week {
                gap: 3px;
            }

            .day-cell {
                min-height: 70px;
                padding: 4px 4px 2px 4px;
            }

            .day-number {
                font-size: 12px;
                margin-bottom: 4px;
            }

            .event-bar {
                min-height: 18px;
                padding: 0 4px;
            }

            .event-bar .event-label {
                font-size: 8px;
            }

            .calendar-title {
                font-size: 20px;
            }

            .month-year {
                font-size: 18px;
                min-width: 150px;
            }

            .nav-btn {
                padding: 8px 15px;
                font-size: 14px;
            }

            .add-event-btn {
                padding: 10px 20px;
                font-size: 14px;
            }

            .date-inputs {
                grid-template-columns: 1fr;
            }

            .modal {
                padding: 20px;
                width: 95%;
            }
        }

        @media (max-width: 480px) {
            .calendar-header {
                flex-direction: column;
                align-items: stretch;
            }

            .nav-controls {
                justify-content: center;
                flex-wrap: wrap;
            }

            .day-cell {
                min-height: 60px;
                padding: 3px 3px 2px 3px;
            }

            .event-bar {
                min-height: 14px;
                padding: 0 3px;
                border-radius: 4px;
            }

            .event-bar .event-label {
                font-size: 7px;
            }

            .day-number {
                font-size: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="calendar-header">
            <div class="calendar-title">
                <span>Kalender</span>
            </div>
            <div class="nav-controls">
                <button class="nav-btn" onclick="changeMonth(-1)">◀</button>
                <div class="month-year" id="monthYear"></div>
                <button class="nav-btn" onclick="changeMonth(1)">▶</button>
                <button class="add-event-btn" onclick="openAddEventModal()">+ Tambah Event</button>
            </div>
        </div>

        <div class="calendar-wrapper" id="calendarWrapper">
            <div class="calendar-grid" id="calendarGrid"></div>
        </div>

        <div class="events-list-section">
            <div class="events-list-title">
                Daftar Event Bulan Ini
                <span style="font-size:14px; font-weight:400; color:#718096;" id="eventCount"></span>
            </div>
            <div class="events-list" id="eventsList"></div>
        </div>
    </div>

    <div class="modal-overlay" id="eventModal">
        <div class="modal">
            <h2 class="modal-title" id="modalTitle">Tambah Event Baru</h2>
            <form id="eventForm">
                <input type="hidden" id="eventId" value="">
                
                <div class="form-group">
                    <label>Judul Event</label>
                    <input type="text" id="eventTitle" placeholder="Masukkan judul event..." required>
                </div>

                <div class="form-group">
                    <div class="date-inputs">
                        <div>
                            <label>Tanggal Mulai</label>
                            <input type="date" id="eventStartDate" required>
                        </div>
                        <div>
                            <label>Tanggal Akhir</label>
                            <input type="date" id="eventEndDate" required>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea id="eventDescription" placeholder="Deskripsi lengkap event..."></textarea>
                </div>

                <div class="form-group">
                    <label>Warna</label>
                    <div class="color-picker" id="colorPicker">
                        <div class="color-option selected" style="background:#4CAF50;" data-color="#4CAF50" onclick="selectColor(this)"></div>
                        <div class="color-option" style="background:#2196F3;" data-color="#2196F3" onclick="selectColor(this)"></div>
                        <div class="color-option" style="background:#FF9800;" data-color="#FF9800" onclick="selectColor(this)"></div>
                        <div class="color-option" style="background:#F44336;" data-color="#F44336" onclick="selectColor(this)"></div>
                        <div class="color-option" style="background:#9C27B0;" data-color="#9C27B0" onclick="selectColor(this)"></div>
                        <div class="color-option" style="background:#00BCD4;" data-color="#00BCD4" onclick="selectColor(this)"></div>
                        <div class="color-option" style="background:#8BC34A;" data-color="#8BC34A" onclick="selectColor(this)"></div>
                        <div class="color-option" style="background:#FF6B6B;" data-color="#FF6B6B" onclick="selectColor(this)"></div>
                    </div>
                    <input type="hidden" id="eventColor" value="#4CAF50">
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Batal</button>
                    <button type="submit" class="btn btn-primary" id="saveBtn">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay detail-modal" id="detailModal">
        <div class="modal">
            <div id="detailContent">
                <div class="detail-title" id="detailTitle">Judul Event</div>
                <div class="detail-date" id="detailDate">1 Januari 2024</div>
                <div class="detail-description" id="detailDescription">Deskripsi event...</div>
                <div class="modal-actions">
                    <button class="btn btn-secondary" onclick="closeDetailModal()">Tutup</button>
                    <button class="btn btn-primary" onclick="editFromDetail()">Edit</button>
                    <button class="btn btn-danger" onclick="deleteFromDetail()">Hapus</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentDate = new Date();
        let currentMonth = currentDate.getMonth();
        let currentYear = currentDate.getFullYear();
        let selectedColor = '#4CAF50';
        let editingEventId = null;
        let detailEventId = null;

        function loadEvents() {
            fetch('?action=get_events&month=' + currentMonth + '&year=' + currentYear)
                .then(response => response.json())
                .then(data => {
                    renderCalendar(data);
                    renderEventsList(data);
                })
                .catch(error => console.error('Error:', error));
        }

        function renderCalendar(events) {
            const grid = document.getElementById('calendarGrid');
            grid.innerHTML = '';
            
            // Header
            const headerRow = document.createElement('div');
            headerRow.className = 'calendar-week';
            headerRow.style.cssText = 'margin-bottom: 4px;';
            
            const dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
            dayNames.forEach(name => {
                const div = document.createElement('div');
                div.className = 'day-name';
                div.textContent = name;
                headerRow.appendChild(div);
            });
            grid.appendChild(headerRow);

            const firstDay = new Date(currentYear, currentMonth, 1);
            const lastDay = new Date(currentYear, currentMonth + 1, 0);
            const daysInMonth = lastDay.getDate();
            const startingDay = firstDay.getDay();

            // Build weeks
            const weeks = [];
            let currentWeek = [];
            
            // Previous month days
            const prevMonthLastDay = new Date(currentYear, currentMonth, 0).getDate();
            for (let i = startingDay - 1; i >= 0; i--) {
                const day = prevMonthLastDay - i;
                const date = new Date(currentYear, currentMonth - 1, day);
                currentWeek.push({ day, isOtherMonth: true, date });
            }

            // Current month days
            const today = new Date();
            for (let day = 1; day <= daysInMonth; day++) {
                const date = new Date(currentYear, currentMonth, day);
                const isToday = day === today.getDate() && currentMonth === today.getMonth() && currentYear === today.getFullYear();
                currentWeek.push({ day, isOtherMonth: false, date, isToday });
                
                if (currentWeek.length === 7) {
                    weeks.push(currentWeek);
                    currentWeek = [];
                }
            }

            // Next month days
            if (currentWeek.length > 0) {
                let day = 1;
                while (currentWeek.length < 7) {
                    const date = new Date(currentYear, currentMonth + 1, day);
                    currentWeek.push({ day, isOtherMonth: true, date });
                    day++;
                }
                weeks.push(currentWeek);
            }

            const monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            document.getElementById('monthYear').textContent = monthNames[currentMonth] + ' ' + currentYear;

            // Store week data
            window._weeks = [];

            // Render each week
            weeks.forEach((week, weekIndex) => {
                const weekRow = document.createElement('div');
                weekRow.className = 'calendar-week';
                weekRow.dataset.weekIndex = weekIndex;
                
                // Create layer for events
                const layer = document.createElement('div');
                layer.className = 'week-events-layer';
                layer.dataset.weekIndex = weekIndex;
                weekRow.appendChild(layer);
                
                // Create day cells
                const cellData = [];
                week.forEach(dayData => {
                    const cell = createDayCell(
                        dayData.day, 
                        dayData.isOtherMonth, 
                        dayData.date, 
                        dayData.isToday || false
                    );
                    weekRow.appendChild(cell);
                    cellData.push({
                        element: cell,
                        date: dayData.date,
                        isOtherMonth: dayData.isOtherMonth
                    });
                });
                
                grid.appendChild(weekRow);
                
                // Store week info
                window._weeks.push({
                    element: weekRow,
                    layer: layer,
                    index: weekIndex,
                    cells: cellData,
                    start: new Date(week[0].date),
                    end: new Date(week[6].date)
                });
            });

            // Render events after DOM is built
            setTimeout(() => {
                renderEventsWithLanes(events);
            }, 50);
        }

        function createDayCell(day, isOtherMonth, date, isToday = false) {
            const div = document.createElement('div');
            div.className = 'day-cell';
            if (isOtherMonth) div.classList.add('other-month');
            if (isToday) div.classList.add('today');

            const numberDiv = document.createElement('div');
            numberDiv.className = 'day-number';
            numberDiv.textContent = day;
            div.appendChild(numberDiv);

            const dateStr = formatDate(date);
            div.dataset.date = dateStr;

            div.onclick = () => {
                openAddEventModalWithDate(dateStr);
            };

            return div;
        }

        function renderEventsWithLanes(events) {
            if (!events || events.length === 0) return;

            const weeks = window._weeks || [];
            if (weeks.length === 0) return;

            // Process each week
            weeks.forEach((week, weekIndex) => {
                const weekEvents = [];
                
                // Find events that intersect with this week
                events.forEach(event => {
                    const start = new Date(event.start_date + 'T00:00:00');
                    const end = new Date(event.end_date + 'T00:00:00');
                    
                    const weekStart = new Date(week.start);
                    const weekEnd = new Date(week.end);
                    
                    const clipStart = start < weekStart ? new Date(weekStart) : new Date(start);
                    const clipEnd = end > weekEnd ? new Date(weekEnd) : new Date(end);
                    
                    if (clipStart <= clipEnd && clipStart <= weekEnd && clipEnd >= weekStart) {
                        weekEvents.push({
                            event: event,
                            clipStart: clipStart,
                            clipEnd: clipEnd
                        });
                    }
                });

                if (weekEvents.length === 0) return;

                // Assign lanes using collision detection
                const lanes = [];
                
                weekEvents.forEach((item) => {
                    let lane = 0;
                    let found = false;
                    
                    while (!found) {
                        let collision = false;
                        const laneEvents = lanes.filter(l => l.lane === lane);
                        for (const existing of laneEvents) {
                            const overlapStart = new Date(Math.max(item.clipStart.getTime(), existing.clipStart.getTime()));
                            const overlapEnd = new Date(Math.min(item.clipEnd.getTime(), existing.clipEnd.getTime()));
                            if (overlapStart <= overlapEnd) {
                                collision = true;
                                break;
                            }
                        }
                        if (!collision) {
                            found = true;
                        } else {
                            lane++;
                        }
                    }
                    
                    lanes.push({
                        event: item.event,
                        clipStart: item.clipStart,
                        clipEnd: item.clipEnd,
                        lane: lane
                    });
                });

                // Calculate max lanes for this week
                const maxLane = lanes.reduce((max, item) => Math.max(max, item.lane), 0);
                const totalLanes = maxLane + 1;
                
                // Adjust week row height
                const weekElement = weeks[weekIndex].element;
                const baseHeight = 100;
                const laneHeight = 26;
                const extraHeight = totalLanes * laneHeight;
                
                const dayCells = weekElement.querySelectorAll('.day-cell');
                dayCells.forEach(cell => {
                    cell.style.minHeight = (baseHeight + extraHeight) + 'px';
                });

                // Get cell positions within this week
                const layer = weeks[weekIndex].layer;
                const weekRect = weekElement.getBoundingClientRect();
                
                const cellPositions = [];
                const cells = weekElement.querySelectorAll('.day-cell');
                cells.forEach((cell) => {
                    const rect = cell.getBoundingClientRect();
                    const dateStr = cell.dataset.date;
                    if (dateStr) {
                        const dateObj = new Date(dateStr + 'T00:00:00');
                        if (!isNaN(dateObj.getTime()) && dateObj.getMonth() === currentMonth) {
                            cellPositions.push({
                                element: cell,
                                left: rect.left - weekRect.left,
                                top: rect.top - weekRect.top,
                                width: rect.width,
                                height: rect.height,
                                date: dateObj,
                                dateStr: dateStr
                            });
                        }
                    }
                });

                // Render each event in this week
                lanes.forEach((item) => {
                    const { event, clipStart, clipEnd, lane } = item;
                    
                    // Find start and end cells
                    let startCell = null;
                    let endCell = null;
                    
                    for (const cell of cellPositions) {
                        const cellDateStr = cell.dateStr;
                        const startStr = formatDate(clipStart);
                        const endStr = formatDate(clipEnd);
                        
                        if (cellDateStr === startStr) {
                            startCell = cell;
                        }
                        if (cellDateStr === endStr) {
                            endCell = cell;
                        }
                    }
                    
                    if (!startCell || !endCell) return;

                    // Calculate bar position within the week
                    const padding = 4;
                    const barHeight = 24;
                    const topOffset = 50; // Increased from 22 to give more space from date number
                    const laneOffset = lane * (barHeight + 2);
                    
                    let left = startCell.left + padding;
                    let width = (endCell.left + endCell.width - padding) - left;
                    
                    if (width < 10) width = 10;

                    // Create bar
                    const barEl = document.createElement('div');
                    barEl.className = 'event-bar';
                    barEl.style.left = left + 'px';
                    barEl.style.top = (topOffset + laneOffset) + 'px';
                    barEl.style.width = width + 'px';
                    barEl.style.height = barHeight + 'px';
                    barEl.style.background = event.color || '#4CAF50';
                    barEl.style.borderRadius = '6px';
                    barEl.style.opacity = '0.85';
                    
                    const label = document.createElement('span');
                    label.className = 'event-label';
                    label.textContent = event.title;
                    barEl.appendChild(label);
                    
                    const isSingleDay = event.start_date === event.end_date;
                    barEl.title = event.title + 
                        (isSingleDay ? ' (Satu Hari)\n' : ' (Berkelanjutan)\n') + 
                        formatDisplayDate(event.start_date) + 
                        (!isSingleDay ? ' → ' + formatDisplayDate(event.end_date) : '') + 
                        '\n' + (event.description || 'Tidak ada deskripsi');
                    
                    barEl.onclick = (e) => {
                        e.stopPropagation();
                        showEventDetail(event.id);
                    };
                    
                    layer.appendChild(barEl);
                });
            });
        }

        function formatDate(date) {
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return year + '-' + month + '-' + day;
        }

        function renderEventsList(events) {
            const list = document.getElementById('eventsList');
            const count = document.getElementById('eventCount');
            
            if (!events || events.length === 0) {
                list.innerHTML = '<div class="no-events">Belum ada event untuk bulan ini</div>';
                count.textContent = '(0)';
                return;
            }

            count.textContent = '(' + events.length + ')';
            list.innerHTML = '';
            
            events.forEach(event => {
                const card = document.createElement('div');
                card.className = 'event-card';
                card.style.borderLeftColor = event.color || '#4CAF50';
                
                const info = document.createElement('div');
                info.className = 'event-card-info';
                
                const title = document.createElement('div');
                title.className = 'event-card-title';
                title.textContent = event.title;
                
                const date = document.createElement('div');
                date.className = 'event-card-date';
                const isSingleDay = event.start_date === event.end_date;
                if (isSingleDay) {
                    date.textContent = formatDisplayDate(event.start_date);
                } else {
                    date.textContent = formatDisplayDate(event.start_date) + ' → ' + formatDisplayDate(event.end_date);
                }
                
                info.appendChild(title);
                info.appendChild(date);
                card.appendChild(info);
                
                card.onclick = () => showEventDetail(event.id);
                list.appendChild(card);
            });
        }

        function formatDisplayDate(dateStr) {
            const date = new Date(dateStr + 'T00:00:00');
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            return date.getDate() + ' ' + months[date.getMonth()] + ' ' + date.getFullYear();
        }

        function changeMonth(delta) {
            currentMonth += delta;
            if (currentMonth > 11) {
                currentMonth = 0;
                currentYear++;
            } else if (currentMonth < 0) {
                currentMonth = 11;
                currentYear--;
            }
            loadEvents();
        }

        function selectColor(element) {
            document.querySelectorAll('.color-option').forEach(el => el.classList.remove('selected'));
            element.classList.add('selected');
            selectedColor = element.dataset.color;
            document.getElementById('eventColor').value = selectedColor;
        }

        function openAddEventModal() {
            editingEventId = null;
            document.getElementById('modalTitle').textContent = 'Tambah Event Baru';
            document.getElementById('eventForm').reset();
            document.getElementById('eventId').value = '';
            document.getElementById('eventColor').value = selectedColor;
            document.querySelector('.color-option.selected')?.classList.remove('selected');
            document.querySelector('.color-option')?.classList.add('selected');
            
            const today = new Date();
            const dateStr = formatDate(today);
            document.getElementById('eventStartDate').value = dateStr;
            document.getElementById('eventEndDate').value = dateStr;
            
            document.getElementById('eventModal').classList.add('active');
        }

        function openAddEventModalWithDate(dateStr) {
            openAddEventModal();
            document.getElementById('eventStartDate').value = dateStr;
            document.getElementById('eventEndDate').value = dateStr;
        }

        function closeModal() {
            document.getElementById('eventModal').classList.remove('active');
        }

        function closeDetailModal() {
            document.getElementById('detailModal').classList.remove('active');
        }

        function showEventDetail(eventId) {
            fetch('?action=get_event&id=' + eventId)
                .then(response => response.json())
                .then(event => {
                    if (event.error) {
                        alert(event.error);
                        return;
                    }
                    
                    detailEventId = eventId;
                    document.getElementById('detailTitle').textContent = event.title;
                    
                    const isSingleDay = event.start_date === event.end_date;
                    let dateText = formatDisplayDate(event.start_date);
                    if (!isSingleDay) {
                        dateText += ' → ' + formatDisplayDate(event.end_date);
                    }
                    document.getElementById('detailDate').textContent = dateText;
                    document.getElementById('detailDescription').textContent = event.description || 'Tidak ada deskripsi';
                    
                    document.getElementById('detailModal').classList.add('active');
                })
                .catch(error => console.error('Error:', error));
        }

        function editFromDetail() {
            closeDetailModal();
            fetch('?action=get_event&id=' + detailEventId)
                .then(response => response.json())
                .then(event => {
                    openEditEventModal(event);
                })
                .catch(error => console.error('Error:', error));
        }

        function deleteFromDetail() {
            if (confirm('Apakah Anda yakin ingin menghapus event ini?')) {
                fetch('?action=delete_event&id=' + detailEventId, {
                    method: 'POST'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        closeDetailModal();
                        loadEvents();
                    } else {
                        alert(data.error || 'Gagal menghapus event');
                    }
                })
                .catch(error => console.error('Error:', error));
            }
        }

        function openEditEventModal(event) {
            editingEventId = event.id;
            document.getElementById('modalTitle').textContent = 'Edit Event';
            document.getElementById('eventId').value = event.id;
            document.getElementById('eventTitle').value = event.title;
            document.getElementById('eventDescription').value = event.description || '';
            
            selectedColor = event.color || '#4CAF50';
            document.querySelectorAll('.color-option').forEach(el => {
                el.classList.toggle('selected', el.dataset.color === selectedColor);
            });
            document.getElementById('eventColor').value = selectedColor;
            
            document.getElementById('eventStartDate').value = event.start_date;
            document.getElementById('eventEndDate').value = event.end_date || event.start_date;
            
            document.getElementById('eventModal').classList.add('active');
        }

        document.getElementById('eventForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData();
            const eventId = document.getElementById('eventId').value;
            if (eventId) formData.append('id', eventId);
            
            formData.append('title', document.getElementById('eventTitle').value);
            formData.append('description', document.getElementById('eventDescription').value);
            formData.append('color', document.getElementById('eventColor').value);
            formData.append('start_date', document.getElementById('eventStartDate').value);
            formData.append('end_date', document.getElementById('eventEndDate').value);
            
            const action = eventId ? 'update_event' : 'add_event';
            
            fetch('?action=' + action, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    closeModal();
                    loadEvents();
                } else {
                    alert(data.error || 'Gagal menyimpan event');
                }
            })
            .catch(error => console.error('Error:', error));
        });

        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                }
            });
        });

        // Handle resize
        let resizeTimer;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => {
                loadEvents();
            }, 300);
        });

        loadEvents();
    </script>
</body>
</html>