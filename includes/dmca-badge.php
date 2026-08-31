<?php
/**
 * DMCA Protection Badge Component
 * Displays DMCA.com protection badge on the website
 */
?>
<div class="dmca-badge-container">
    <a href="https://www.dmca.com/Protection/Status.aspx?ID=eb83b87e-3066-4588-b384-9a46ecbcce2e" 
       title="DMCA.com Protection Status" 
       class="dmca-badge" 
       target="_blank">
        <img src="https://images.dmca.com/Badges/dmca_protected_sml_120ad.png?ID=eb83b87e-3066-4588-b384-9a46ecbcce2e" 
             alt="DMCA.com Protection Status" />
    </a>
</div>

<style>
.dmca-badge-container {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 9999;
    transition: transform 0.3s ease;
}

.dmca-badge-container:hover {
    transform: scale(1.05);
}

.dmca-badge {
    display: block;
    text-decoration: none;
}

.dmca-badge img {
    width: 120px;
    height: auto;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
    transition: box-shadow 0.3s ease;
}

.dmca-badge img:hover {
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.5);
}

/* Mobile responsive */
@media (max-width: 768px) {
    .dmca-badge-container {
        bottom: 10px;
        right: 10px;
    }
    
    .dmca-badge img {
        width: 80px;
    }
}
</style>
