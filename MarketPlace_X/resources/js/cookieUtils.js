// Helper function to get a cookie by name
export const getCookie = (name) => {
    const value = `; ${document.cookie}`;
    const parts = value.split(`; ${name}=`);
    if (parts.length === 2) return parts.pop().split(";").shift();
};

// Function to save product details to cookies
export const saveProductDetailsToCookie = (product) => {
    const cookieName = "viewed_products";
    const maxProducts = 25;

    // Get viewed products from the cookie
    let viewedProducts = JSON.parse(getCookie(cookieName) || "[]");

    // Check if product is already in the list
    const existingProductIndex = viewedProducts.findIndex(
        (item) => item.id === product.id
    );

    if (existingProductIndex !== -1) {
        // Remove the existing product if it exists
        viewedProducts.splice(existingProductIndex, 1);
    }

    // Add new product details
    viewedProducts.push(product);

    // If more than 25 products, remove the oldest
    if (viewedProducts.length > maxProducts) {
        viewedProducts.shift();
    }

    // Update cookie with new product list
    document.cookie = `${cookieName}=${JSON.stringify(
        viewedProducts
    )}; path=/; max-age=31536000`;
};

// Function to set or update a cookie by name
export const setCookie = (name, value, days = 31) => {
    const maxAge = days * 24 * 60 * 60; // Convert days to seconds
    document.cookie = `${name}=${value}; path=/; max-age=${maxAge}`;
};
