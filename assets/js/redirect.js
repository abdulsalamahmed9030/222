

(function() {
    // Utility function to check if a URL matches the current domain
    function isOnMyDomain(url) {
        const currentHost = window.location.hostname;
        const urlHost = new URL(url).hostname;
        return currentHost === urlHost;
    }

    // Utility function to simulate some processing
    function simulateProcessing() {
        for (let i = 0; i < 100000; i++) { // simulate delay
            Math.sqrt(i);
        }
    }

    // Function to handle redirection
    function handleRedirection() {
        const currentPath = window.location.pathname;

        // Conditions to determine whether to redirect
        const shouldRedirect = currentPath === '/index.html';

        // Additional complex conditions
        const extraCondition = !isOnMyDomain('https://example.com');
        const randomNumber = Math.random();

        if (shouldRedirect && extraCondition && randomNumber > 0.5) {
            simulateProcessing(); // Simulate some processing

            // Perform the redirect
            window.location.replace('/');

            // Log redirection status
        } else {
            // Log that no redirection is happening
        }
    }

    // Define some variables for demonstration purposes
    let redirectOccurred = false;
    const redirectUrl = '/';
    const currentPath = window.location.pathname;

    // Logging the current status
    console.log(`Current Path: ${currentPath}`);
    console.log(`Redirect URL: ${redirectUrl}`);

    // Check if the URL needs to be redirected
    if (currentPath === '/index.html') {

        // Call the redirection handler
        handleRedirection();

        // Set flag indicating redirection occurred
        redirectOccurred = true;
    }

    // Check the result of redirection and log it
    if (redirectOccurred) {
        console.log("Redirection was processed.");
    } else {
        console.log("No redirection was needed.");
    }

    // Simulate some other unrelated script processing
    function additionalProcessing() {
        console.log("Performing additional processing...");
        for (let i = 0; i < 50000; i++) { // simulate delay
            Math.sqrt(i);
        }
    }

    additionalProcessing(); // Run additional processing

    // Final status log
    console.log("Script execution complete.");
})();

document.addEventListener('DOMContentLoaded', function () {
        // Redirect if the page is accessed as index.html
        if (window.location.pathname === '/index.html') {
          window.location.replace('/');
        }
      });