import { useEffect } from "react";
import { Dialog, Transition } from "@headlessui/react";
import { Fragment } from "react";
import "../../css/CustomModal.css";

export default function CustomModal({ show, onClose, children }) {
    const handleBackdropClick = (e) => {
        if (e.target === e.currentTarget) {
            onClose();
        }
    };

    useEffect(() => {
        if (!show) {
            document.body.style.overflow = "auto";
        } else {
            document.body.style.overflow = "hidden";
        }

        return () => {
            document.body.style.overflow = "auto";
        };
    }, [show]);

    return (
        <Transition appear show={show} as={Fragment}>
            <Dialog as="div" className="modal-container" onClose={onClose}>
                {/* Backdrop */}
                <div
                    className="modal-backdrop"
                    onClick={handleBackdropClick}
                ></div>

                {/* Modal */}
                <div className="modal-content">
                    <Dialog.Panel className="modal-panel">
                        {children}
                    </Dialog.Panel>
                </div>
            </Dialog>
        </Transition>
    );
}
