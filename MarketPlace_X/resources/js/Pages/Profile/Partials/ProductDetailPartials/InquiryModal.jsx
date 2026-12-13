import React, { useState, useEffect } from "react";
import axios from "axios";
import LoadingDots from "@/Components/LoadingDots";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faX } from "@fortawesome/free-solid-svg-icons";

const InquiryModal = ({ isOpen, onClose, product, triggerToast }) => {
    const [message, setMessage] = useState("");
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState(null);

    const handleSendMessage = async () => {
        setLoading(true);
        setError(null);

        const subject = `[OfferQ]-[${product.id}]-[${product.name}]`;

        const fullMessage = `${subject}-[${message}]`;

        try {
            const response = await axios.post("/api/messages/add", {
                sender_id: product.senderId,
                reciver_id: product.receiverId,
                content: fullMessage,
            });

            if (response.data.success) {
                setMessage("");
                triggerToast("success", "Wiadomość została wysłana!");
                onClose();
            } else {
                setError(response.data.message);
                triggerToast("error", response.data.message);
            }
        } catch (error) {
            setError("Wystąpił błąd podczas wysyłania wiadomości.");
            triggerToast(
                "error",
                "Wystąpił błąd podczas wysyłania wiadomości."
            );
        } finally {
            setLoading(false);
        }
    };

    if (!isOpen) return null;

    return (
        <div className="modal-overlay" onClick={onClose}>
            <div className="modal-content" onClick={(e) => e.stopPropagation()}>
                <h1>Zapytaj o ofertę</h1>
                <div className="label">
                    <div className="img-container">
                        <img src={product.image} alt={product.name} />
                    </div>

                    <h2>{product.name}</h2>
                </div>
                <textarea
                    value={message}
                    onChange={(e) => setMessage(e.target.value)}
                    placeholder="Wpisz swoją wiadomość..."
                />
                {error && <p className="error-message">{error}</p>}
                <button
                    className="send-button"
                    onClick={handleSendMessage}
                    disabled={loading}
                >
                    {loading ? <LoadingDots /> : "Wyślij"}
                </button>
                <button className="close-button" onClick={onClose}>
                    <FontAwesomeIcon icon={faX} />
                </button>
            </div>
        </div>
    );
};

export default InquiryModal;
