import React, { useState } from "react";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faTimes } from "@fortawesome/free-solid-svg-icons";
import "../../css/MyShop.css"; // Import the CSS file

const ImageNameInput = ({ onImageChange }) => {
    const [imagePreviews, setImagePreviews] = useState([]);
    const [error, setError] = useState("");

    const handleImageChange = (event) => {
        const files = Array.from(event.target.files);
        setError("");

        if (imagePreviews.length + files.length > 10) {
            setError("Możesz przesłać maksymalnie 10 zdjęć.");
            return;
        }

        const validFiles = files.filter((file) => {
            if (file.size > 1.5 * 1024 * 1024) {
                setError(
                    `Plik ${file.name} jest za duży. Maksymalny rozmiar to 1,5 MB.`
                );
                return false;
            }
            return true;
        });

        if (validFiles.length === 0) {
            return;
        }

        const previews = validFiles.map((file) => {
            const reader = new FileReader();
            return new Promise((resolve) => {
                reader.onloadend = () => {
                    resolve({ file, preview: reader.result });
                };
                reader.readAsDataURL(file);
            });
        });

        Promise.all(previews).then((previewsData) => {
            const newImages = [...imagePreviews, ...previewsData];
            setImagePreviews(newImages);
            onImageChange(newImages.map((img) => img.file));
        });
    };

    const handleRemoveImage = (index) => {
        const updatedImages = imagePreviews.filter((_, i) => i !== index);
        setImagePreviews(updatedImages);
        onImageChange(updatedImages.map((img) => img.file));
    };

    const handleSetMainImage = (index) => {
        const updatedImages = [...imagePreviews];
        const [mainImage] = updatedImages.splice(index, 1);
        updatedImages.unshift(mainImage);
        setImagePreviews(updatedImages);
        onImageChange(updatedImages.map((img) => img.file));
    };

    return (
        <div className="image-name-input">
            <div className="form-group">
                <label>Wybierz zdjęcia {imagePreviews.length} / 10:</label>
                <div className="input-image">
                    <input
                        type="file"
                        name="image_name[]"
                        accept=".jpg, .jpeg, .png"
                        multiple
                        onChange={handleImageChange}
                    />
                    {error && <div className="error-message">{error}</div>}

                    {imagePreviews.length > 0 && (
                        <div className="image-previews">
                            <div className="main-image-container">
                                <h5>Główne zdjęcie:</h5>
                                <div className="main-image">
                                    <img
                                        src={imagePreviews[0].preview}
                                        alt="Główne zdjęcie"
                                    />
                                    <FontAwesomeIcon
                                        icon={faTimes}
                                        className="remove-button"
                                        onClick={() => handleRemoveImage(0)}
                                    />
                                </div>
                            </div>

                            <div className="other-images-container">
                                <h5>Pozostałe zdjęcia:</h5>
                                <div className="other-image-grid">
                                    {imagePreviews.map(
                                        (image, index) =>
                                            index !== 0 && (
                                                <div
                                                    key={index}
                                                    className="other-images"
                                                >
                                                    <img
                                                        src={image.preview}
                                                        alt={`Zdjęcie ${
                                                            index + 1
                                                        }`}
                                                    />
                                                    <FontAwesomeIcon
                                                        icon={faTimes}
                                                        className="remove-button"
                                                        onClick={() =>
                                                            handleRemoveImage(
                                                                index
                                                            )
                                                        }
                                                    />
                                                    <span
                                                        className="main-image-button"
                                                        onClick={() =>
                                                            handleSetMainImage(
                                                                index
                                                            )
                                                        }
                                                    >
                                                        Ustaw jako główne
                                                    </span>
                                                </div>
                                            )
                                    )}
                                </div>
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </div>
    );
};

export default ImageNameInput;
