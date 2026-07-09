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
    }

    .sidebar input[type="text"] {
        width: 80%;
        padding: 8px;
        margin: 10px;
        border-radius: 4px;
        border: none;

    }

    .sidebar a {
        display: block;
        padding: 12px 20px;
        text-decoration: none;
        color: white;
        font-size: 16px;
        transition: opacity 0.3s;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .sidebar a:hover {
        background-color: #34495e;
    }

    /* Content pushed to right of sidebar */
    .content {
        margin-left: 50px;

        overflow-x: auto;

    }

    table {
        border-collapse: collapse;
        width: 100%;
        min-width: 800px;
        /* force horizontal scroll for wide tables */
    }

    th,
    td {
        padding: 8px;
        border: 1px solid #ddd;
        text-align: center;
    }

    th {
        background-color: #f4f4f4;
    }

    .sidebar.collapsed~.content {
        margin-left: 60px;
        width: calc(100% - 60px);
    }

    .sidebar.collapsed input[type="text"] {
        opacity: 0;
        pointer-events: none;
    }
    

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

    .sidebar.collapsed {
        width: 60px;
    }

    .sidebar.collapsed a span {
        display: none;
    }

    #sidebar {
        transition: none;
    }
</style>

<div class="sidebar" id="sidebar">
    <button class="toggle-btn" onclick="toggleSidebar()">&#9776;</button>
    <input type="text" placeholder="Search...">
    <a href="displayhod.php"><span>View Faculty Details</span></a>
    <a href="designation.php"><span>View Faculty Details by designation</span></a>
</div>


<script>
// Apply saved state before page renders
(function () {
    const savedState = sessionStorage.getItem("sidebarState");
    const sidebar = document.getElementById("sidebar");
    if (sidebar) {
        if (savedState === "collapsed") {
            sidebar.classList.add("collapsed");
        } else {
            sidebar.classList.remove("collapsed");
        }
    }
})();

// Toggle sidebar and save state
function toggleSidebar() {
    const sidebar = document.getElementById("sidebar");
    sidebar.classList.toggle("collapsed");
    sessionStorage.setItem(
        "sidebarState",
        sidebar.classList.contains("collapsed") ? "collapsed" : "open"
    );
}

// Auto-close sidebar when clicking a menu link
document.querySelectorAll("#sidebar a").forEach(link => {
    link.addEventListener("click", () => {
        const sidebar = document.getElementById("sidebar");
        sidebar.classList.add("collapsed");
        sessionStorage.setItem("sidebarState", "collapsed");
    });
});
</script>
