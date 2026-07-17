// doctor.js

// JavaScript to handle the sidebar toggle
document.getElementById('hamburgerIcon').addEventListener('click', function () {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    sidebar.classList.toggle('sidebar-collapsed');
    mainContent.classList.toggle('main-content-collapsed');
});

function toggleAutoRefresh() {
    let autoRefresh = false;
    let refreshInterval;
    const button = document.getElementById('refreshButton');

    autoRefresh = !autoRefresh;
    if (autoRefresh) {
        button.classList.add('btn-danger');
        button.classList.remove('btn-primary');
        button.innerText = 'Auto Refresh: ON';
        refreshInterval = setInterval(() => {
            window.location.reload();
        }, 1000);
    } else {
        button.classList.remove('btn-danger');
        button.classList.add('btn-primary');
        button.innerText = 'Auto Refresh: OFF';
        clearInterval(refreshInterval);
    }
}

// Function to update the time display
function updateTime() {
    const now = new Date();
    const hours = now.getHours().toString().padStart(2, '0');
    const minutes = now.getMinutes().toString().padStart(2, '0');
    const seconds = now.getSeconds().toString().padStart(2, '0');
    const timeString = `${hours}:${minutes}:${seconds}`;
    document.getElementById('timeDisplay').textContent = timeString;
}

// Initial call to display time immediately on load
updateTime();

// Update the time every second
setInterval(updateTime, 1000);

// Function to update the clock hands
function updateClock() {
    const now = new Date();

    // Calculate angles
    const seconds = now.getSeconds();
    const minutes = now.getMinutes();
    const hours = now.getHours();

    const secondDegrees = (seconds / 60) * 360 + 90; // 90 degrees offset to start from 12 o'clock
    const minuteDegrees = (minutes / 60) * 360 + (seconds / 60) * 6 + 90; // Offset by seconds
    const hourDegrees = (hours / 12) * 360 + (minutes / 60) * 30 + 90; // Offset by minutes

    // Apply rotation to the hands
    document.querySelector('.second-hand').style.transform = `rotate(${secondDegrees}deg)`;
    document.querySelector('.minute-hand').style.transform = `rotate(${minuteDegrees}deg)`;
    document.querySelector('.hour-hand').style.transform = `rotate(${hourDegrees}deg)`;
}

// Initial call
updateClock();

// Update the clock every second
setInterval(updateClock, 1000);

// For search functionality
document.getElementById('searchBar').addEventListener('input', function() {
    // Get the value of the search input
    const searchQuery = this.value.toLowerCase();
    
    // Get all table rows
    const rows = document.querySelectorAll('table tbody tr');
    
    rows.forEach(row => {
        // Get the text content of each row
        const rowText = row.textContent.toLowerCase();
        
        // Check if the row contains the search query
        if (rowText.includes(searchQuery)) {
            row.style.display = ''; // Show the row
        } else {
            row.style.display = 'none'; // Hide the row
        }
    });
});


 // JavaScript to clear sucessfull and error  message after 3 seconds
        window.addEventListener('load', function() {
            const message = document.querySelector('.message');
            if (message) {
                setTimeout(() => {
                    message.style.display = 'none';
                }, 3000);
            }
        });
		
		
		
		
		

    // Validate Medicine Form
    document.getElementById('medicine-form').onsubmit = function (e) {
        var medicine = document.getElementById('medicine').value.trim();
        if (medicine === '') {
            alert('Please select a medicine before submitting.');
            e.preventDefault(); // Prevent form submission
            return false;
        }
        return true;
    };

    // Validate Medical Test Form
    document.getElementById('labtest').onsubmit = function (e) {
        var labTest = document.getElementById('labtest').value.trim();
        if (labTest === '') {
            alert('Please enter a medical test description.');
            e.preventDefault();
            return false;
        }
        return true;
    };

    // Validate Symptoms Form
    document.getElementById('sym-form').onsubmit = function (e) {
        var sym = document.getElementById('sym').value.trim();
        if (sym === '') {
            alert('Please enter symptoms.');
            e.preventDefault();
            return false;
        }
        return true;
    };

    // Validate Notes Form
    document.getElementById('note-form').onsubmit = function (e) {
        var noteText = document.getElementById('Note-text').value.trim();
        if (noteText === '') {
            alert('Please enter a note.');
            e.preventDefault();
            return false;
        }
        return true;
    };


// doctor.js

function updateLastActivity() {
    fetch('update_activity.php') // PHP script that updates last_activity
        .catch(error => console.error('Error updating last activity:', error));
}

// Call updateLastActivity every 5 minutes
setInterval(updateLastActivity, 300000); // 300,000ms = 5 minutes

// Sidebar toggle functionality
document.getElementById('hamburgerIcon').addEventListener('click', function () {
    document.getElementById('sidebar').classList.toggle('collapsed');
    document.getElementById('mainContent').classList.toggle('expanded');
    document.querySelector('.navbar').classList.toggle('expanded');
});
