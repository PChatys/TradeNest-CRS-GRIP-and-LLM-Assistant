import React, { useState, useEffect } from "react";
import axios from "axios";
import "../../css/MyShop.css";
import Toast from "@/Components/Toast";
import MyShopNavigation from "./Profile/Partials/MyShopPartials/MyShopNavigation";
import ImageNameInputEditor from "@/Components/ImageNameInputEditor";
import MyShopNavbar from "./Profile/Partials/MyShopPartials/MyShopNavbar";
import Footer from "@/Components/Footer";
import Loading from "@/Components/Loading";
import LoadingDots from "@/Components/LoadingDots";
import "../../css/MyShop.css";

export default function MyShopEditProduct({ productId, auth }) {
    const [productData, setProductData] = useState({
        seller_id: null,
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
        image_name: [],
        path: [],
    });
    const [sellerId, setSellerId] = useState(null);
    const [imageErrors, setImageErrors] = useState([]);
    const [imageFiles, setImageFiles] = useState([]);
    const [imageNames, setImageNames] = useState([]);
    const [imagePaths, setImagePaths] = useState([]);
    const [categories, setCategories] = useState([]);
    const [error, setError] = useState("");
    const [toastType, setToastType] = useState(null);
    const [toastMessage, setToastMessage] = useState("");
    const [loading, setLoading] = useState(true);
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

    const fetchProduct = async () => {
        setLoading(true);
        try {
            const response = await axios.get(`/api/products/${productId}`);
            const product = response.data;
            setProductData({
                ...product,
                image_name:
                    product.image_product.map(
                        (image) => image.image_proper_name
                    ) || [],
                path: product.image_product.map((image) => image.path) || [],
                seller_id: product.seller_id,
            });
            setSellerId(product.seller_id);
            setImageNames(
                product.image_product.map((image) => image.image_proper_name)
            );
            setImagePaths(product.image_product.map((image) => image.path));

            const mainCategory = categories.find((category) =>
                category.group_category.some((group) =>
                    group.category.some(
                        (subCategory) =>
                            subCategory.category_id === product.category_id
                    )
                )
            );

            const groupCategory =
                mainCategory?.group_category.find((group) =>
                    group.category.some(
                        (subCategory) =>
                            subCategory.category_id === product.category_id
                    )
                ) || null;

            setSelectedMainCategory(mainCategory);
            setSelectedGroupCategory(groupCategory);
        } catch (error) {
            setError("Błąd podczas pobierania danych produktu.");
            triggerToast("error", "Błąd podczas pobierania danych produktu.");
        } finally {
            setLoading(false);
        }
    };

    const fetchCategories = async () => {
        try {
            const response = await axios.get("/api/categories/list");
            setCategories(response.data);
        } catch (error) {
            setError("Błąd podczas pobierania kategorii.");
            triggerToast("error", "Błąd podczas pobierania kategorii.");
        }
    };

    useEffect(() => {
        fetchCategories();
    }, [productId, auth.user.id]);

    useEffect(() => {
        fetchProduct();
    }, [categories]);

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
        setImageNames((prev) => [...prev, ...names]);
    };

    const handleImageOrderChange = (updatedImages, updatedPaths) => {
        setImageNames(updatedImages);
        setImagePaths(updatedPaths);
    };

    const handleDeleteImage = (updatedImages, updatedPaths) => {
        setImageNames(updatedImages);
        setImagePaths(updatedPaths);
    };

    // const handleMainImageChange = (mainImageIndex) => {
    //     const reorderedImages = [...imageNames];
    //     const reorderedPaths = [...imagePaths];
    //     const [mainImage] = reorderedImages.splice(mainImageIndex, 1);
    //     const [mainPath] = reorderedPaths.splice(mainImageIndex, 1);
    //     reorderedImages.unshift(mainImage);
    //     reorderedPaths.unshift(mainPath);
    //     setImageNames(reorderedImages);
    //     setImagePaths(reorderedPaths);
    // };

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

        if (!productData.name || !productData.price || !productData.quantity) {
            setError("Wszystkie pola są wymagane!");
            triggerToast("warning", "Wszystkie pola są wymagane!");
            setIsSubmitting(false);
            return;
        }

        const imageArray = productData.image_name.join(",").split(",");
        if (imageNames.length === 0) {
            setError("Nazwa obrazu jest wymagana!");
            triggerToast("warning", "Nazwa obrazu jest wymagana!");
            setIsSubmitting(false);
            return;
        }

        try {
            const formData = new FormData();
            formData.append("seller_id", sellerId);
            formData.append("image_name", productData.image_name);

            //Uwaga nie jest przesyłane image_name !!!!!!!!!! [Trzeba to naprawić do kontrolera update_photo]
            // Object.keys(productData).forEach((key) => {
            //     formData.append(key, productData[key]);
            // });

            Array.from(imageFiles).forEach((file) => {
                formData.append("image_file[]", file);
            });

            imageNames.forEach((name, index) => {
                formData.append("image_name_new[]", name);
                formData.append("image_path[]", imagePaths[index]);
            });

            const response = await axios.put(
                `/api/products/update/${productId}`,
                productData
            );

            if (response.data.success) {
                const response2 = await axios.post(
                    `/api/products/update_photo/${productId}`,
                    formData,
                    {
                        headers: {
                            "Content-Type": "multipart/form-data",
                        },
                    }
                );

                if (response2.data.success) {
                    setError("");
                    triggerToast("success", "Produkt zaktualizowany");
                } else {
                    // console.log("Upload response:", response2.data);
                    setError(
                        "Błąd przy przesyłaniu zdjęć: " + response2.data.message
                    );
                    triggerToast("success", "Produkt zaktualizowany");
                    setIsSubmitting(false);
                }
            } else {
                setError("Błąd: " + response.data.message);
                triggerToast("success", "Produkt zaktualizowany");
                setIsSubmitting(false);
            }
            await fetchProduct();
        } catch (error) {
            console.error("Error during upload:", error);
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
            const errors = error.response?.data.data
                ? Object.entries(error.response.data.data).flatMap(
                      ([key, messages]) =>
                          messages.map((message) => `${key}: ${message}`)
                  )
                : [];

            setImageErrors(errors);
            setIsSubmitting(false);
            await fetchProduct();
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
                        <h1>Edytuj Produkt</h1>
                        {/* {error && <div className="error-message">{error}</div>} */}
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
                                        value={
                                            selectedMainCategory?.main_category_id ||
                                            ""
                                        }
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
                                                value={
                                                    selectedGroupCategory?.group_category_id ||
                                                    ""
                                                }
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
                                                value={
                                                    productData.category_id ||
                                                    ""
                                                }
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

                            <ImageNameInputEditor
                                imageName={imageNames}
                                imagePaths={imagePaths}
                                onImageChange={handleImageChange}
                                onImageOrderChange={handleImageOrderChange}
                                onDeleteImage={handleDeleteImage}
                            />

                            <div>
                                {imageErrors && imageErrors.length > 0 && (
                                    <div className="error-list">
                                        <ul>
                                            {imageErrors.map((error, index) => (
                                                <li key={index}>{error}</li>
                                            ))}
                                        </ul>
                                    </div>
                                )}
                            </div>

                            <button
                                type="submit"
                                className="btn btn-primary"
                                disabled={isSubmitting}
                            >
                                {isSubmitting ? (
                                    <span className="loading-spinner">
                                        <LoadingDots />
                                    </span>
                                ) : (
                                    "Zaktualizuj Produkt"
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
