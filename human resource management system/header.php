<div style="display: flex; align-items: center ; padding: 15px 25px; background: #f8f9fa; border-bottom: 1px solid #ccc;">
    <a href="dashboard.php" style="text-decoration: none; display: flex; align-items: center;">
        <img src="WEB PICS/LOGO 2.jpg" alt="HR Logo" style="height: 50px; margin-right: 15px;   border-radius: 10px;">
        <h1 style="margin: 0; font-size: 24px; color: #333; position: relative;">
            <span class="hover-line">Human Resource Management System</span>
        </h1>
    </a>
</div>

<style>
    .hover-line {
        display: inline-block;
        position: relative;
        color: #333;
        transition: color 0.3s;
    }

    .hover-line::after {
        content: '';
        position: absolute;
        left: 0;
        bottom: -3px;
        height: 2px;
        width: 0;
        background-color: #007BFF;
        transition: width 0.3s ease;
    }

    a:hover .hover-line::after {
        width: 100%;
    }

    a:hover .hover-line {
        color: #007BFF;
    }
</style>