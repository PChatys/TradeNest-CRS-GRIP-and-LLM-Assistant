import React, { useEffect } from "react";
import "../../../css/ProductDetail.css";

const SuccessPanel = ({ item, onClose, onContinueShopping, onGoToCart }) => {
    useEffect(() => {
        // Close panel if clicked outside
        const handleClickOutside = (event) => {
            if (event.target.closest(".success-panel-container")) return;
            onClose();
        };

        document.addEventListener("click", handleClickOutside);
        return () => document.removeEventListener("click", handleClickOutside);
    }, [onClose]);

    return (
        <div className="success-panel-overlay">
            <div className="success-panel-container">
                <button className="success-panel-close" onClick={onClose}>
                    &times;
                </button>
                <h2>Dodano do koszyka!</h2>
                <div className="success-panel-item">
                    <div className="success-panel-item-image-container">
                        <img
                            src={item.image || "/images/digital-picture.png"}
                            alt={item.name}
                            className="success-panel-item-image"
                        />
                    </div>
                    <div className="success-panel-item-details">
                        <h3>{item.name}</h3>
                        <p>Cena: {item.price} zł</p>
                        <p>Ilość: {item.quantity}</p>
                    </div>
                </div>
                <div className="success-panel-buttons">
                    <button
                        className="success-panel-button"
                        onClick={onContinueShopping}
                    >
                        Kontynuuj zakupy
                    </button>
                    <button
                        className="success-panel-button"
                        onClick={onGoToCart}
                    >
                        Przejdź do koszyka
                    </button>
                </div>
            </div>
        </div>
    );
};

export default SuccessPanel;
