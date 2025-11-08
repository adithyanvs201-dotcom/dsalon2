// Google Reviews Configuration
// IMPORTANT: Replace these with your actual values
const GOOGLE_CONFIG = {
    // Get your Google Place ID from: https://developers.google.com/maps/documentation/places/web-service/place-id
    placeId: 'ChIJR7eChCrjBzsRGWHld8ppwOk', // Your Google Place ID
    
    // Get your API Key from: https://console.cloud.google.com/google/maps-apis
    apiKey: 'AIzaSyCKX9zla0sONICgJiQZ0EWSl-Ta3cDNTGU', // Your Google Maps API key
    
    // Number of reviews to display
    maxReviews: 6,
    
    // Google Review URL for "Show All" button
    googleReviewUrl: 'https://www.google.com/search?q=d+salon+perumbavoor+&sca_esv=0b7c28f53f4526bc&sxsrf=AE3TifODMwmSrU-WTRXs5J_uPDKsTcjqwg%3A1762629113822&ei=-ZUPacz_Md_G4-EPlK2ZgAc&ved=0ahUKEwiM4MyRoeOQAxVf4zgGHZRWBnAQ4dUDCBE&uact=5&oq=d+salon+perumbavoor+&gs_lp=Egxnd3Mtd2l6LXNlcnAiFGQgc2Fsb24gcGVydW1iYXZvb3IgMgoQIxiABBgnGIoFMgQQIxgnMgUQABiABDIGEAAYFhgeMgIQJjIIEAAYgAQYogQyCBAAGIAEGKIESPMXUKQJWPQScAF4AZABAJgBkwGgAcIHqgEDMC43uAEDyAEA-AEBmAIIoALdB8ICChAAGLADGNYEGEfCAgsQABiABBiGAxiKBZgDAIgGAZAGCJIHAzEuN6AHsDKyBwMwLje4B9kHwgcFMC43LjHIBxQ&sclient=gws-wiz-serp#lrd=0x3b07e32a8482b747:0xe9c069ca77e56119,1,,,,'
};

// Fallback reviews (will be shown if Google API fails or not configured)
const FALLBACK_REVIEWS = [
    {
        author_name: 'John Smith',
        rating: 5,
        relative_time_description: '2 weeks ago',
        text: 'Excellent service! The stylist was very professional and gave me exactly what I wanted. My son loved his haircut too. Highly recommended!'
    },
    {
        author_name: 'Michael Johnson',
        rating: 5,
        relative_time_description: '1 month ago',
        text: 'Best haircut I\'ve had in years! The staff is friendly and the atmosphere is great. Will definitely be coming back.'
    },
    {
        author_name: 'David Wilson',
        rating: 5,
        relative_time_description: '3 weeks ago',
        text: 'Took my 5-year-old for his first proper haircut. The team made him feel so comfortable and he left with a great cut. Thank you!'
    },
    {
        author_name: 'Robert Brown',
        rating: 5,
        relative_time_description: '1 week ago',
        text: 'Professional service with attention to detail. The fade was perfect and the beard trim was exactly what I asked for. Great value for money!'
    },
    {
        author_name: 'James Anderson',
        rating: 5,
        relative_time_description: '2 months ago',
        text: 'Amazing experience! The barber took time to understand what I wanted and delivered perfectly. Clean environment and great service.'
    },
    {
        author_name: 'Chris Martinez',
        rating: 5,
        relative_time_description: '3 weeks ago',
        text: 'Great place for both adults and kids. My son was nervous but the staff made him feel at ease. Excellent haircuts all around!'
    }
];

// Function to create star rating HTML
function createStars(rating) {
    let starsHTML = '';
    for (let i = 1; i <= 5; i++) {
        if (i <= rating) {
            starsHTML += '<span class="star filled">★</span>';
        } else {
            starsHTML += '<span class="star">★</span>';
        }
    }
    return starsHTML;
}

// Function to format date
function formatDate(timeDescription) {
    return timeDescription || 'Recently';
}

// Function to render reviews
function renderReviews(reviews, averageRating, totalRatings) {
    const reviewsGrid = document.getElementById('reviewsGrid');
    const ratingNumber = document.getElementById('ratingNumber');
    const ratingStars = document.getElementById('ratingStars');
    const ratingText = document.getElementById('ratingText');
    
    // Update overall rating
    if (averageRating) {
        ratingNumber.textContent = averageRating.toFixed(1);
        ratingStars.innerHTML = createStars(Math.round(averageRating));
        ratingText.textContent = `Based on ${totalRatings || reviews.length} reviews`;
    }
    
    // Clear loading message
    reviewsGrid.innerHTML = '';
    
    // Render review cards
    reviews.forEach(review => {
        const reviewCard = document.createElement('div');
        reviewCard.className = 'review-card';
        reviewCard.innerHTML = `
            <div class="review-header">
                <div class="reviewer-info">
                    <h4>${review.author_name || 'Anonymous'}</h4>
                    <div class="review-stars">
                        ${createStars(review.rating)}
                    </div>
                </div>
                <span class="review-date">${formatDate(review.relative_time_description)}</span>
            </div>
            <p class="review-text">"${review.text}"</p>
        `;
        reviewsGrid.appendChild(reviewCard);
    });
    
    // Add "Show All Reviews" button after reviews
    const showAllButton = document.createElement('div');
    showAllButton.className = 'show-all-reviews';
    showAllButton.style.cssText = 'grid-column: 1 / -1; text-align: center; margin-top: 2rem;';
    showAllButton.innerHTML = `
        <a href="${GOOGLE_CONFIG.googleReviewUrl}" target="_blank" rel="noopener noreferrer" class="btn btn-primary" style="display: inline-block;">
            View All Reviews on Google
        </a>
    `;
    reviewsGrid.appendChild(showAllButton);
}

// Function to fetch Google Reviews using Places API
async function fetchGoogleReviews() {
    // Check if API key and Place ID are configured
    if (GOOGLE_CONFIG.apiKey === 'YOUR_API_KEY' || GOOGLE_CONFIG.placeId === 'YOUR_PLACE_ID') {
        console.warn('Google API not configured. Using fallback reviews.');
        renderReviews(FALLBACK_REVIEWS, 4.9, 127);
        return;
    }
    
    // Use backend proxy method (only requires Places API REST, not Maps JavaScript API)
    // This is the recommended method as it doesn't require enabling Maps JavaScript API
    const proxyUrl = 'api/get-google-reviews.php';
    
    try {
        const response = await fetch(`${proxyUrl}?placeId=${GOOGLE_CONFIG.placeId}`);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        
        // Log full response for debugging
        console.log('Google API Response:', data);
        
        if (data.status === 'OK' && data.result) {
            if (data.result.reviews && data.result.reviews.length > 0) {
                const reviews = data.result.reviews.slice(0, GOOGLE_CONFIG.maxReviews);
                renderReviews(reviews, data.result.rating, data.result.user_ratings_total);
            } else {
                console.warn('No reviews found in API response. Using fallback reviews.');
                console.log('Available fields:', Object.keys(data.result || {}));
                renderReviews(FALLBACK_REVIEWS, 4.9, 127);
            }
        } else if (data.error) {
            // Handle proxy errors
            console.error('Proxy Error:', data.error);
            renderReviews(FALLBACK_REVIEWS, 4.9, 127);
        } else {
            // Handle API errors
            console.error('API Error Status:', data.status);
            console.error('Error Message:', data.error_message);
            console.error('Full Error Response:', data);
            
            // Show user-friendly error message
            const errorMsg = data.error_message || data.status || 'Failed to load reviews';
            console.error('Error:', errorMsg);
            
            renderReviews(FALLBACK_REVIEWS, 4.9, 127);
        }
    } catch (error) {
        console.error('Error fetching reviews from proxy:', error);
        renderReviews(FALLBACK_REVIEWS, 4.9, 127);
    }
}

// Helper function to format date
function formatRelativeTime(publishTime) {
    if (!publishTime) return 'Recently';
    
    const now = new Date();
    const published = new Date(publishTime);
    const diffMs = now - published;
    const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));
    
    if (diffDays === 0) return 'Today';
    if (diffDays === 1) return 'Yesterday';
    if (diffDays < 7) return `${diffDays} days ago`;
    if (diffDays < 30) {
        const weeks = Math.floor(diffDays / 7);
        return `${weeks} week${weeks > 1 ? 's' : ''} ago`;
    }
    if (diffDays < 365) {
        const months = Math.floor(diffDays / 30);
        return `${months} month${months > 1 ? 's' : ''} ago`;
    }
    const years = Math.floor(diffDays / 365);
    return `${years} year${years > 1 ? 's' : ''} ago`;
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    // Use backend proxy method (recommended - only requires Places API REST, not Maps JavaScript API)
    // This avoids the need to enable Maps JavaScript API
    if (GOOGLE_CONFIG.apiKey !== 'YOUR_API_KEY' && GOOGLE_CONFIG.placeId !== 'YOUR_PLACE_ID') {
        fetchGoogleReviews();
    } else {
        // Use fallback reviews if not configured
        renderReviews(FALLBACK_REVIEWS, 4.9, 127);
    }
});

