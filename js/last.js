// Wait for the window to load completely
window.addEventListener('load', function() {
    // Select the page loader element
    var pageLoader = document.querySelector('.fc-page-loader');
    // Hide the loader by adding the 'hide' class
    pageLoader.classList.add('hide');
});
document.querySelector('.fc-close').addEventListener('click', function(e) {
    e.preventDefault();
    document.getElementById('contact').style.display = 'none';
});
