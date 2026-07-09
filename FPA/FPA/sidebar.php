<style>
    body {
        margin: 0;
        font-family: Arial, sans-serif;
    }

    .sidebar {
        width: 250px;
        background-color: #2c3e50;
        color: white;
        height: 100vh;
        position: fixed;
        left: 0;
        top: 0;
        padding-top: 20px;
        text-align: left;
        transition: width 0.3s;
        /* Added transition for smooth collapse */
    }

    .sidebar a {
        display: flex;
        /* Use flexbox for alignment */
        align-items: center;
        /* Vertically center icon and text */
        padding: 12px 20px;
        text-decoration: none;
        color: white;
        font-size: 16px;
        white-space: nowrap;
        /* Prevent text from wrapping */
        overflow: hidden;
    }

    .sidebar a i {
        margin-right: 10px;
        /* Space between icon and text */
    }

    .sidebar a:hover {
        background-color: #34495e;
    }

    /* Styles for the hamburger button */
    .toggle-btn {
        background: none;
        border: none;
        color: white;
        font-size: 24px;
        cursor: pointer;
        margin-left: 15px;
        margin-bottom: 10px;
        float: right;
        margin-right: 10px;
    }

    /* --- MODIFIED: Styles for the collapsed state --- */
    .sidebar.collapsed {
        width: 60px;
    }

    /* Hide text when collapsed */
    .sidebar.collapsed a span {
        display: none;
    }

    /* --- MODIFIED: Adjust content margin based on sidebar state --- */
    .content {
        transition: margin-left 0.3s;
        /* Smooth transition for content */
        padding: 20px;
        overflow-x: auto;
    }
</style>

<div class="sidebar" id="sidebar">
    <button class="toggle-btn" onclick="toggleSidebar()">&#9776;</button><br><br><br>

    <a href="main.php">
        <i class="fas fa-upload"></i>
        <span>Upload Faculty Details</span>
    </a>

    <a href="displayja_part_a.php">
        <i class="fas fa-eye"></i>
        <span>View Faculty Details</span>
    </a>
</div>

<script>
    // This function runs when the page first loads to set the initial sidebar state
    function applyInitialSidebarState() {
        const sidebar = document.getElementById("sidebar");
        // MODIFIED: Use a specific ID for the content wrapper for reliability
        const content = document.getElementById("main-content"); 
        const savedState = sessionStorage.getItem("sidebarState");

        if (sidebar && content) {
            if (savedState === "collapsed") {
                sidebar.classList.add("collapsed");
                content.style.marginLeft = "60px";
            } else {
                sidebar.classList.remove("collapsed");
                content.style.marginLeft = "250px";
            }
        }
    }

    // Toggle sidebar visibility and save its state
    function toggleSidebar() {
        const sidebar = document.getElementById("sidebar");
        // MODIFIED: Use a specific ID here as well
        const content = document.getElementById("main-content"); 
        
        sidebar.classList.toggle("collapsed");

        if (sidebar.classList.contains("collapsed")) {
            content.style.marginLeft = "60px";
            sessionStorage.setItem("sidebarState", "collapsed");
        } else {
            content.style.marginLeft = "250px";
            sessionStorage.setItem("sidebarState", "open");
        }
    }
    
    // Ensure the script runs after the DOM is fully loaded
    document.addEventListener('DOMContentLoaded', function() {
        applyInitialSidebarState();
    });
</script>