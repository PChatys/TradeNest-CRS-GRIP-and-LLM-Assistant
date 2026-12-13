import React, { useState, useEffect } from "react";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import {
    faChevronLeft,
    faChevronRight,
} from "@fortawesome/free-solid-svg-icons";
import "../../css/Banner.css";

const ImageBanner = () => {
    const images = [
        "../../images/ImageBanner/banner01.webp",
        "../../images/ImageBanner/banner02.webp",
        "../../images/ImageBanner/banner03.webp",
    ];

    const [currentImageIndex, setCurrentImageIndex] = useState(0);

    // Automatyczna zmiana obrazów co 5 sekund
    useEffect(() => {
        const interval = setInterval(() => {
            handleNext();
        }, 5000);

        return () => clearInterval(interval);
    }, [currentImageIndex]);

    const handleNext = () => {
        setCurrentImageIndex((prevIndex) => (prevIndex + 1) % images.length);
    };

    const handlePrevious = () => {
        setCurrentImageIndex((prevIndex) =>
            prevIndex === 0 ? images.length - 1 : prevIndex - 1
        );
    };

    const handleDotClick = (index) => {
        setCurrentImageIndex(index);
    };

    return (
        <div className="banner-container">
            <button
                className="banner-arrow left-arrow"
                onClick={handlePrevious}
            >
                <FontAwesomeIcon icon={faChevronLeft} />
            </button>

            {images.map((image, index) => (
                <img
                    key={index}
                    src={image}
                    alt={`Banner ${index + 1}`}
                    className={`banner-image ${
                        index === currentImageIndex ? "active" : ""
                    }`}
                />
            ))}

            <button className="banner-arrow right-arrow" onClick={handleNext}>
                <FontAwesomeIcon icon={faChevronRight} />
            </button>

            <div className="dots">
                {images.map((_, index) => (
                    <div
                        key={index}
                        className={`dot ${
                            index === currentImageIndex ? "active" : ""
                        }`}
                        onClick={() => handleDotClick(index)}
                    ></div>
                ))}
            </div>
        </div>
    );
};

export default ImageBanner;
