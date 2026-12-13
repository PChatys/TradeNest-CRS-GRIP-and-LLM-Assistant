import React, { useState, useEffect } from "react";
import axios from "axios";
import Footer from "@/Components/Footer";
import MyShopNavbar from "./Profile/Partials/MyShopPartials/MyShopNavbar";
import Loading from "@/Components/Loading";
import Toast from "@/Components/Toast";
import LoadingDots from "@/Components/LoadingDots";
import MyShopNavigation from "./Profile/Partials/MyShopPartials/MyShopNavigation";
import ImageNameInput from "@/Components/ImageNameInput";
import "../../css/MyShop.css";

export default function MyShopAddProduct({ auth }) {
    const [loading, setLoading] = useState(true);
    const [toastType, setToastType] = useState(null);
    const [toastMessage, setToastMessage] = useState("");
    const [error, setError] = useState(null);
    const [sellerId, setSellerId] = useState(null);
    const [productData, setProductData] = useState({
        seller_id: sellerId,
        name: "",
        price: "",
        quantity: "",
        condition: "",
        description: "",
        category_id: "",
        length: "",
        width: "",
        height: "",
        weight: "",
    });
    const [imageFiles, setImageFiles] = useState([]);
    const [imageNames, setImageNames] = useState([]);
    const [categories, setCategories] = useState([]);
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [selectedMainCategory, setSelectedMainCategory] = useState(null);
    const [selectedGroupCategory, setSelectedGroupCategory] = useState(null);

    const triggerToast = (type, message) => {
        setToastType(null);
        setToastMessage("");

        setTimeout(() => {
            setToastType(type);
            setToastMessage(message);
        }, 100);
    };

    useEffect(() => {
        const fetchSellerInfo = async () => {
            setLoading(true);
            try {
                const response = await axios.get(
                    `/api/sellers/show?user_id=${auth.user.id}`
                );
                if (response.data.success && response.data.seller) {
                    setSellerId(response.data.seller.seller_id);
                } else {
                    setError("Nie znaleziono sprzedawcy.");
                    triggerToast("error", "Nie znaleziono sprzedawcy.");
                }
            } catch (error) {
                console.error("Failed to fetch seller information:", error);
                setError("Błąd podczas pobierania informacji o sprzedawcy.");
                triggerToast(
                    "error",
                    "Błąd podczas pobierania informacji o sprzedawcy."
                );
            } finally {
                setLoading(false);
            }
        };

        fetchSellerInfo();
    }, [auth.user.id]);

    useEffect(() => {
        setProductData((prevData) => ({
            ...prevData,
            seller_id: sellerId,
        }));
    }, [sellerId]);

    useEffect(() => {
        const fetchCategories = async () => {
            try {
                const response = await axios.get("/api/categories/list");
                setCategories(response.data);
            } catch (error) {
                console.error("Failed to fetch categories:", error);
                setError("Błąd podczas pobierania kategorii.");
                triggerToast("error", "Błąd podczas pobierania kategorii.");
            }
        };

        fetchCategories();
    }, []);

    const handleDimensionChange = (e) => {
        const { name, value } = e.target;

        const validatedValue = ["height", "length", "width"].includes(name)
            ? Math.max(0, Math.min(Number(value), 10000))
            : value;

        setProductData({
            ...productData,
            [name]: validatedValue,
        });
    };

    const handleChange = (e) => {
        setProductData({ ...productData, [e.target.name]: e.target.value });
    };

    const handleImageChange = (files) => {
        setImageFiles(files);
        const names = Array.from(files).map((file) => file.name);
        setImageNames(names);
    };

    const handleMainCategoryChange = (e) => {
        const mainCategory = mainCategories.find(
            (cat) => cat.main_category_id === parseInt(e.target.value)
        );
        setSelectedMainCategory(mainCategory);
        setSelectedGroupCategory(null); // Reset group category

        if (mainCategory?.name === "Inne") {
            const inneCategory = mainCategory.group_category[0].category[0];
            setProductData((prevData) => ({
                ...prevData,
                category_id: inneCategory.category_id,
            }));
        } else {
            setProductData((prevData) => ({
                ...prevData,
                category_id: "", // Reset subcategory when main category changes
            }));
        }
    };

    const handleGroupCategoryChange = (e) => {
        const groupCategory = groupCategories.find(
            (groupCategory) =>
                groupCategory.group_category_id === parseInt(e.target.value)
        );
        setSelectedGroupCategory(groupCategory);

        if (groupCategory?.name === "Inne") {
            const inneCategory = groupCategory.category[0];
            setProductData((prevData) => ({
                ...prevData,
                category_id: inneCategory.category_id,
            }));
        } else {
            setProductData((prevData) => ({
                ...prevData,
                category_id: "", // Reset subcategory when group category changes
            }));
        }
    };

    const handleSubCategoryChange = (e) => {
        const subCategory = selectedGroupCategory.category.find(
            (category) => category.category_id === parseInt(e.target.value)
        );

        setProductData((prevData) => ({
            ...prevData,
            category_id: subCategory ? subCategory.category_id : "",
        }));
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setIsSubmitting(true);

        if (!productData.seller_id) {
            setError("ID sprzedawcy jest wymagane!");
            triggerToast("warning", "ID sprzedawcy jest wymagane!");
            setIsSubmitting(false);
            return;
        }

        if (imageNames.length === 0) {
            setError("Dodaj zdjęcie produktu!");
            triggerToast("warning", "Dodaj zdjęcie produktu!");
            setIsSubmitting(false);
            return;
        }

        if (imageFiles.length === 0) {
            setError("!");
            triggerToast("warning", "!");
            setIsSubmitting(false);
            return;
        }

        try {
            const formData = new FormData();
            Object.keys(productData).forEach((key) => {
                formData.append(key, productData[key]);
            });

            Array.from(imageFiles).forEach((file) => {
                formData.append("image_file[]", file);
            });

            imageNames.forEach((name) => {
                formData.append("image_name[]", name);
            });

            const response = await axios.post("/api/products/add", formData, {
                headers: {
                    "Content-Type": "multipart/form-data",
                },
            });
            if (response.data.success) {
                setError("");
                triggerToast("success", "Produkt dodany.");
                setTimeout(() => {
                    window.location.href = "/sklep/produkty";
                }, 1000);
            } else {
                setError("Błąd: " + response.data.message);
                triggerToast("error", response.data.message);
                setIsSubmitting(false);
            }
        } catch (error) {
            console.error("Failed to add product:", error.response.data);
            setError(
                "Błąd: " +
                    (error.response?.data.message ||
                        "Wystąpił nieoczekiwany błąd.")
            );
            triggerToast(
                "error",
                "Błąd: " +
                    (error.response?.data.message ||
                        "Wystąpił nieoczekiwany błąd.")
            );
            setIsSubmitting(false);
        }
    };

    const mainCategories = categories.filter(
        (category) => category.main_category_id
    );

    const groupCategories =
        selectedMainCategory && selectedMainCategory.group_category
            ? selectedMainCategory.group_category
            : [];

    const subCategories =
        selectedGroupCategory && selectedGroupCategory.category
            ? selectedGroupCategory.category
            : [];

    if (loading) {
        return (
            <>
                <MyShopNavbar user={auth.user} sellerId={sellerId} />
                <div className="myshop-container">
                    <MyShopNavigation sellerId={sellerId} />
                    <div className="myshop-right-container">
                        <div className="modal-content">
                            <Loading />
                        </div>
                    </div>
                </div>
                <Footer />
            </>
        );
    }

    return (
        <>
            <MyShopNavbar user={auth.user} sellerId={sellerId} />
            <div className="myshop-container">
                <MyShopNavigation sellerId={sellerId} />
                <div className="myshop-right-container">
                    <div className="modal-content">
                        <h1>Dodaj Nowy Produkt</h1>
                        <form onSubmit={handleSubmit}>
                            <div className="form-group">
                                <label>Nazwa Produktu:</label>
                                <input
                                    type="text"
                                    name="name"
                                    value={productData.name}
                                    onChange={handleChange}
                                    required
                                />
                            </div>
                            <div className="form-row">
                                <div className="form-group">
                                    <label>Cena:</label>
                                    <input
                                        type="number"
                                        name="price"
                                        value={productData.price}
                                        onChange={handleChange}
                                        required
                                    />
                                </div>
                                <div className="form-group">
                                    <label>Ilość:</label>
                                    <input
                                        type="number"
                                        name="quantity"
                                        value={productData.quantity}
                                        onChange={handleChange}
                                        required
                                    />
                                </div>
                                <div className="form-group">
                                    <label>Stan:</label>
                                    <select
                                        name="condition"
                                        value={productData.condition}
                                        onChange={handleChange}
                                        required
                                    >
                                        <option value="">Wybierz stan</option>
                                        <option value="nowy">Nowy</option>
                                        <option value="używany">Używany</option>
                                    </select>
                                </div>
                            </div>
                            <div className="form-row">
                                <div className="form-group">
                                    <label>Kategoria Główna:</label>
                                    <select
                                        name="main_category"
                                        onChange={handleMainCategoryChange}
                                        required
                                    >
                                        <option value="">
                                            Wybierz kategorię
                                        </option>
                                        {mainCategories.map((category) => (
                                            <option
                                                key={category.main_category_id}
                                                value={
                                                    category.main_category_id
                                                }
                                            >
                                                {category.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                {selectedMainCategory &&
                                    selectedMainCategory.name !== "Inne" && (
                                        <div className="form-group">
                                            <label>Grupa Kategorii:</label>
                                            <select
                                                name="group_category"
                                                onChange={
                                                    handleGroupCategoryChange
                                                }
                                            >
                                                <option value="">
                                                    Wybierz grupę kategorii
                                                </option>
                                                {groupCategories.map(
                                                    (groupCategory) => (
                                                        <option
                                                            key={
                                                                groupCategory.group_category_id
                                                            }
                                                            value={
                                                                groupCategory.group_category_id
                                                            }
                                                        >
                                                            {groupCategory.name}
                                                        </option>
                                                    )
                                                )}
                                            </select>
                                        </div>
                                    )}

                                {selectedGroupCategory &&
                                    selectedGroupCategory.name !== "Inne" && (
                                        <div className="form-group">
                                            <label>Podkategoria:</label>
                                            <select
                                                name="category_id"
                                                onChange={
                                                    handleSubCategoryChange
                                                }
                                                required
                                            >
                                                <option value="">
                                                    Wybierz podkategorię
                                                </option>
                                                {subCategories.map(
                                                    (subCategory) => (
                                                        <option
                                                            key={
                                                                subCategory.category_id
                                                            }
                                                            value={
                                                                subCategory.category_id
                                                            }
                                                        >
                                                            {subCategory.name}
                                                        </option>
                                                    )
                                                )}
                                            </select>
                                        </div>
                                    )}
                            </div>
                            <div className="form-row">
                                <div className="form-column">
                                    <div className="form-group">
                                        <label>Długość (cm):</label>
                                        <input
                                            type="number"
                                            name="length"
                                            value={productData.length}
                                            onChange={handleDimensionChange}
                                            required
                                            max={10000}
                                            min={0}
                                            title="Wartość musi być w przedziale 0 - 10,000"
                                        />
                                    </div>
                                    <div className="form-group">
                                        <label>Szerokość (cm):</label>
                                        <input
                                            type="number"
                                            name="width"
                                            value={productData.width}
                                            onChange={handleDimensionChange}
                                            required
                                            max={10000}
                                            min={0}
                                            title="Wartość musi być w przedziale 0 - 10,000"
                                        />
                                    </div>
                                </div>
                                <div className="form-column">
                                    <div className="form-group">
                                        <label>Wysokość (cm):</label>
                                        <input
                                            type="number"
                                            name="height"
                                            value={productData.height}
                                            onChange={handleDimensionChange}
                                            required
                                            max={10000}
                                            min={0}
                                            title="Wartość musi być w przedziale 0 - 10,000"
                                        />
                                    </div>
                                    <div className="form-group">
                                        <label>Waga (kg):</label>
                                        <input
                                            type="number"
                                            name="weight"
                                            value={productData.weight}
                                            onChange={handleDimensionChange}
                                            required
                                            max={10000}
                                            min={0}
                                            title="Wartość musi być w przedziale 0 - 10,000"
                                        />
                                    </div>
                                </div>
                                <div className="form-group">
                                    <div className="cube-3d-container">
                                        <div className="cube">
                                            <div className="face">
                                                <span className="dimension width">
                                                    {productData.width +
                                                        " cm" || "?"}
                                                </span>
                                            </div>
                                            <div className="face"></div>
                                            <div className="face">
                                                <span className="dimension length">
                                                    {productData.length +
                                                        " cm" || "?"}
                                                </span>
                                                <span className="dimension height">
                                                    {productData.height +
                                                        " cm" || "?"}
                                                </span>
                                            </div>
                                            <div className="face"></div>
                                            <div className="face"></div>
                                            <div className="face"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div className="form-group">
                                <label>Opis:</label>
                                <textarea
                                    name="description"
                                    value={productData.description}
                                    onChange={handleChange}
                                    required
                                />
                            </div>

                            <ImageNameInput
                                imageNames={imageNames}
                                onImageChange={handleImageChange}
                            />

                            <button
                                type="submit"
                                className="btn btn-primary"
                                disabled={isSubmitting} // Disable button while submitting
                            >
                                {isSubmitting ? (
                                    <span className="loading-spinner">
                                        <LoadingDots />
                                    </span>
                                ) : (
                                    "Dodaj Produkt"
                                )}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <Footer />
            <Toast type={toastType} message={toastMessage} />
        </>
    );
}
