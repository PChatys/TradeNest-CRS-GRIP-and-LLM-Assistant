import React, { useState, useEffect } from "react";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faTimes } from "@fortawesome/free-solid-svg-icons";
import "../../css/ToastStyles.css";

const Toast = ({ type, message, duration = 4000 }) => {
    if (!message) return null;
    const [isVisible, setIsVisible] = useState(false);

    // Function to show the toast
    const showToast = () => {
        setIsVisible(true);

        // Automatically hide the toast after the specified duration
        setTimeout(() => {
            handleClose();
        }, duration);
    };

    // Function to hide the toast
    const handleClose = () => {
        setIsVisible(false);
    };

    // Effect to trigger the toast visibility on component mount
    useEffect(() => {
        if (message) {
            showToast();
        }
    }, [message]);

    // Function to get the toast's style based on type
    const getToastStyle = () => {
        switch (type) {
            case "success":
                return "toast success-toast";
            case "error":
                return "toast error-toast";
            case "warning":
                return "toast warning-toast";
            default:
                return "toast";
        }
    };

    // If the toast is not visible, don't render it
    if (!isVisible) return null;

    return (
        <div className={getToastStyle()}>
            <div className="toast-message">
                <span>{message}</span>
                <button className="toast-close" onClick={handleClose}>
                    <FontAwesomeIcon icon={faTimes} />
                </button>
            </div>
        </div>
    );
};

export default Toast;
