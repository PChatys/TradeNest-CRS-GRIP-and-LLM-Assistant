import React, { useState, useEffect } from "react";
import Toast from "@/Components/Toast";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import {
    faTimes,
    faArrowLeft,
    faArrowRight,
} from "@fortawesome/free-solid-svg-icons";

export default function ImageNameInputEditor({
    imageName,
    imagePaths,
    onImageChange,
    onImageOrderChange,
    onDeleteImage,
}) {
    const [newImages, setNewImages] = useState([]);
    const [error, setError] = useState("");
    const [toastType, setToastType] = useState(null);
    const [toastMessage, setToastMessage] = useState("");
    const [localImageNames, setLocalImageNames] = useState(imageName);
    const [localImagePaths, setLocalImagePaths] = useState(imagePaths);
    const [imageNameNew, setImageNameNew] = useState([]);
    const [imagePathNew, setImagePathNew] = useState([]);

    const triggerToast = (type, message) => {
        setToastType(null);
        setToastMessage("");

        setTimeout(() => {
            setToastType(type);
            setToastMessage(message);
        }, 100);
    };

    useEffect(() => {
        setImageNameNew(localImageNames); // Sync image names
        setImagePathNew(localImagePaths); // Sync image paths
    }, [localImageNames, localImagePaths]);

    const handleFileChange = (e) => {
        const files = Array.from(e.target.files);
        const currentImageCount = localImageNames.length;

        if (currentImageCount + files.length > 10) {
            setError("Łączna liczba zdjęć nie może przekroczyć 10.");
            triggerToast(
                "warning",
                "Łączna liczba zdjęć nie może przekroczyć 10."
            );
            return;
        }

        const oversizedFiles = files.filter(
            (file) => file.size > 1.5 * 1024 * 1024
        );
        if (oversizedFiles.length > 0) {
            setError("Zdjęcia nie mogą być większe niż 1,5 MB.");
            triggerToast("warning", "Zdjęcia nie mogą być większe niż 1,5 MB.");
            return;
        }

        const updatedNewImages = [...newImages, ...files];
        const updatedNames = [
            ...localImageNames,
            ...files.map((file) => file.name),
        ];
        const updatedPaths = [
            ...localImagePaths,
            ...files.map((file) => URL.createObjectURL(file)),
        ];

        setNewImages(updatedNewImages);
        setLocalImageNames(updatedNames);
        setLocalImagePaths(updatedPaths);
        onImageChange(updatedNewImages);
        setError("");
    };

    const handleDelete = (index, e) => {
        e.preventDefault();

        const updatedNames = [...localImageNames];
        const updatedPaths = [...localImagePaths];

        if (localImageNames[index].endsWith(".webp")) {
            updatedNames.splice(index, 1);
            updatedPaths.splice(index, 1);
        } else {
            let index_new_image = 0;
            for (let i = 0; i < newImages.length; i++) {
                if (newImages[i].name === localImageNames[index]) {
                    index_new_image = i;
                    break;
                }
            }
            const updatedNewImages = [...newImages];
            updatedNewImages.splice(index_new_image, 1);
            updatedNames.splice(index, 1);
            updatedPaths.splice(index, 1);
            setNewImages(updatedNewImages);
        }

        setLocalImageNames(updatedNames);
        setLocalImagePaths(updatedPaths);
        onDeleteImage(updatedNames, updatedPaths, newImages);
    };

    const handleOrderChange = (startIndex, endIndex, e) => {
        e.preventDefault();

        if (endIndex < 0 || endIndex >= localImageNames.length) {
            console.warn("Nieprawidłowy indeks dla przesunięcia");
            return;
        }

        const resultNames = [...localImageNames];
        const resultPaths = [...localImagePaths];

        // console.log("Przesunięcie zdjęcia", startIndex, "na pozycję", endIndex);
        //console.log("Zdjęcia przed przesunięciem:", resultNames);
        //console.log("Ścieżki przed przesunięciem:", resultPaths);

        const [removedName] = resultNames.splice(startIndex, 1);
        const [removedPath] = resultPaths.splice(startIndex, 1);

        resultNames.splice(endIndex, 0, removedName);
        resultPaths.splice(endIndex, 0, removedPath);

        // console.log("Zdjęcia po przesunięciu:", resultNames);
        // console.log("Ścieżki po przesunięciu:", resultPaths);

        setLocalImageNames(resultNames);
        setLocalImagePaths(resultPaths);
        onImageOrderChange(resultNames, resultPaths);
    };

    return (
        <div className="image-name-input">
            {/* {error && <div className="error-message">{error}</div>} */}
            <div className="form-group">
                <label>Ilość zdjęć: {localImageNames.length}/10</label>
                <div className="input-image">
                    {/* {error && <div className="error-message">{error}</div>} */}
                    <div className="other-images-container">
                        <div className="other-image-grid">
                            {localImageNames.map((image, index) => (
                                <div
                                    key={index}
                                    className="other-images"
                                    style={{
                                        border:
                                            index === 0
                                                ? "3px solid yellow"
                                                : "none",
                                    }}
                                >
                                    <img
                                        src={localImagePaths[index]}
                                        alt={image}
                                    />
                                    <FontAwesomeIcon
                                        icon={faTimes}
                                        className="remove-button"
                                        onClick={(e) => handleDelete(index, e)}
                                    />
                                    {index > 0 && (
                                        <>
                                            <span
                                                className="main-image-button"
                                                onClick={(e) =>
                                                    handleOrderChange(
                                                        index,
                                                        0,
                                                        e
                                                    )
                                                }
                                            >
                                                Ustaw jako główne
                                            </span>
                                            <FontAwesomeIcon
                                                icon={faArrowLeft}
                                                className="left-button"
                                                onClick={(e) =>
                                                    handleOrderChange(
                                                        index,
                                                        index - 1,
                                                        e
                                                    )
                                                }
                                            />
                                        </>
                                    )}
                                    {index < localImageNames.length - 1 && (
                                        <FontAwesomeIcon
                                            icon={faArrowRight}
                                            className="right-button"
                                            onClick={(e) =>
                                                handleOrderChange(
                                                    index,
                                                    index + 1,
                                                    e
                                                )
                                            }
                                        />
                                    )}
                                </div>
                            ))}
                        </div>
                    </div>
                    <input
                        type="file"
                        name="image_name[]"
                        accept=".jpg, .jpeg, .png"
                        multiple
                        onChange={handleFileChange}
                    />
                </div>

                {/* Hidden fields for image names and paths */}
                <input
                    type="hidden"
                    name="image_name_new[]"
                    value={imageNameNew.join(",")}
                />
                <input
                    type="hidden"
                    name="image_path[]"
                    value={imagePathNew.join(",")}
                />
            </div>
            <Toast type={toastType} message={toastMessage} />
        </div>
    );
}
