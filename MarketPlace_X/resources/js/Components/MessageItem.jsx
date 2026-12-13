import React, { useEffect, useState } from "react";
import axios from "axios";
import { Link } from "@inertiajs/react";
import LoadingDots from "@/Components/LoadingDots"; // Import the loading component

const MessageItem = ({ message, userId }) => {
    const [product, setProduct] = useState(null);
    const [loadingProduct, setLoadingProduct] = useState(false); // Add loading state

    // Extract the content from the last square brackets
    const match = message.content.match(/\[([^\]]+)\]/g); // Match all square brackets
    const messageContent = match
        ? match[match.length - 1].slice(1, -1)
        : message.content; // Get the last square brackets content

    // Check for "OfferQ" in the first square bracket and extract product_id
    let productId = null;
    if (match && match.length >= 4) {
        const firstBracket = match[0].slice(1, -1); // Get content from the first bracket
        if (firstBracket === "OfferQ") {
            productId = match[1].slice(1, -1); // Get product_id from the second bracket
        }
    }

    // Fetch product data using the productId
    useEffect(() => {
        const fetchProduct = async () => {
            if (productId) {
                setLoadingProduct(true); // Set loading state to true before fetching
                try {
                    const response = await axios.get(
                        `/api/products/${productId}`
                    );
                    setProduct(response.data);
                } catch (error) {
                    console.error("Error fetching product:", error);
                } finally {
                    setLoadingProduct(false); // Set loading state to false after fetching
                }
            }
        };
        fetchProduct();
    }, [productId]);

    const formatProductNameToSlug = (name) => {
        return name
            .toLowerCase()
            .replace(/\s+/g, "-")
            .replace(/[^\w-]+/g, "");
    };

    // Determine the class for message alignment based on sender
    const isSender = message.message_sender_id.id === userId;
    const messageClass = isSender
        ? "message-item sender"
        : "message-item receiver";

    // Format the time to display only hours and minutes
    const time = new Date(message.date_time_of_send).toLocaleTimeString([], {
        hour: "2-digit",
        minute: "2-digit",
    });

    return (
        <div className={messageClass}>
            {productId && (
                <>
                    {loadingProduct ? ( // Display LoadingDots while product is being fetched
                        <LoadingDots />
                    ) : (
                        product &&
                        product.name && ( // Ensure product and product.name are defined
                            <Link
                                href={route("product", {
                                    productName: formatProductNameToSlug(
                                        product.name
                                    ),
                                    productId: product.product_id,
                                })}
                            >
                                <div className="product-info">
                                    <div className="product-image-container">
                                        <img
                                            src={product.image_product[0]?.path}
                                            alt={product.name}
                                        />
                                    </div>
                                    <span className="product-name">
                                        {product.name}
                                    </span>
                                </div>
                            </Link>
                        )
                    )}
                </>
            )}
            <p>{messageContent}</p>
            <div className="message-info">
                <span>{time}</span> {/* Display the formatted time */}
            </div>
        </div>
    );
};

export default MessageItem;
