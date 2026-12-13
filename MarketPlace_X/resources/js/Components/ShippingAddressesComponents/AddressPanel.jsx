import React, { useState } from "react";
import AddressesList from "./AddressesList";
import AddAddressForm from "./AddAddressForm";
import EditAddressForm from "./EditAddressForm";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faTimes } from "@fortawesome/free-solid-svg-icons";
import "../../../css/AddressPanel.css";

export default function AddressPanel({
    closeModal,
    userId,
    setDeliveryAddress,
}) {
    const [showForm, setShowForm] = useState(false);
    const [editingAddress, setEditingAddress] = useState(null);
    const [addressCount, setAddressCount] = useState(0); // Stan dla liczby adresów

    const handleAddAddressClick = () => {
        setEditingAddress(null);
        setShowForm(true);
    };

    const handleFormClose = () => {
        setShowForm(false);
    };

    const handleEditAddressClick = (address) => {
        setEditingAddress(address);
        setShowForm(true);
    };

    const handleOverlayClick = (e) => {
        if (e.target.classList.contains("address-panel-overlay")) {
            closeModal();
        }
    };

    return (
        <div className="address-panel-overlay" onClick={handleOverlayClick}>
            <div className="address-panel-modal">
                <button className="close-modal-button" onClick={closeModal}>
                    <FontAwesomeIcon icon={faTimes} />
                </button>

                <h2 className="addresses-title">Adresy wysyłki</h2>
                {showForm ? (
                    editingAddress ? (
                        <EditAddressForm
                            address={editingAddress}
                            onClose={handleFormClose}
                        />
                    ) : (
                        <AddAddressForm
                            userId={userId}
                            onClose={handleFormClose}
                        />
                    )
                ) : (
                    <AddressesList
                        userId={userId}
                        onEditAddress={handleEditAddressClick}
                        setDeliveryAddress={setDeliveryAddress}
                        setAddressCount={setAddressCount} // Przekazanie funkcji do ustawienia liczby adresów
                    />
                )}
                {/* Ukrycie przycisku, jeśli liczba adresów >= 3 */}
                {!showForm && addressCount < 3 && (
                    <button
                        className="address-buttons-add"
                        onClick={handleAddAddressClick}
                    >
                        Dodaj Adres
                    </button>
                )}
            </div>
        </div>
    );
}
