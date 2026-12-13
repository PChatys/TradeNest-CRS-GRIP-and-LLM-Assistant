import React from "react";
import PropTypes from "prop-types";

const ProductForm = ({
    handleSubmit,
    handleChange,
    handleDimensionChange,
    handleMainCategoryChange,
    handleGroupCategoryChange,
    handleSubCategoryChange,
    handleImageChange,
    productData,
    mainCategories,
    groupCategories,
    subCategories,
    selectedMainCategory,
    selectedGroupCategory,
    imageNames,
    isSubmitting,
}) => {
    return (
        <form role="form" onSubmit={handleSubmit}>
            <div className="form-group">
                <label htmlFor="name">Nazwa Produktu:</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value={productData.name}
                    onChange={handleChange}
                    required
                />
            </div>
            <div className="form-row">
                <div className="form-group">
                    <label htmlFor="price">Cena:</label>
                    <input
                        type="number"
                        id="price"
                        name="price"
                        value={productData.price}
                        onChange={handleChange}
                        required
                    />
                </div>
                <div className="form-group">
                    <label htmlFor="quantity">Ilość:</label>
                    <input
                        type="number"
                        id="quantity"
                        name="quantity"
                        value={productData.quantity}
                        onChange={handleChange}
                        required
                    />
                </div>
                <div className="form-group">
                    <label htmlFor="condition">Stan:</label>
                    <select
                        id="condition"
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
                    <label htmlFor="main_category">Kategoria Główna:</label>
                    <select
                        id="main_category"
                        name="main_category"
                        onChange={handleMainCategoryChange}
                        required
                    >
                        <option value="">Wybierz kategorię</option>
                        {mainCategories.map((category) => (
                            <option
                                key={category.main_category_id}
                                value={category.main_category_id}
                            >
                                {category.name}
                            </option>
                        ))}
                    </select>
                </div>

                {selectedMainCategory &&
                    selectedMainCategory.name !== "Inne" && (
                        <div className="form-group">
                            <label htmlFor="group_category">
                                Grupa Kategorii:
                            </label>
                            <select
                                id="group_category"
                                name="group_category"
                                onChange={handleGroupCategoryChange}
                            >
                                <option value="">
                                    Wybierz grupę kategorii
                                </option>
                                {groupCategories.map((groupCategory) => (
                                    <option
                                        key={groupCategory.group_category_id}
                                        value={groupCategory.group_category_id}
                                    >
                                        {groupCategory.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                    )}

                {selectedGroupCategory &&
                    selectedGroupCategory.name !== "Inne" && (
                        <div className="form-group">
                            <label htmlFor="category_id">Podkategoria:</label>
                            <select
                                id="category_id"
                                name="category_id"
                                onChange={handleSubCategoryChange}
                                required
                            >
                                <option value="">Wybierz podkategorię</option>
                                {subCategories.map((subCategory) => (
                                    <option
                                        key={subCategory.category_id}
                                        value={subCategory.category_id}
                                    >
                                        {subCategory.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                    )}
            </div>
            <div className="form-row">
                <div className="form-column">
                    <div className="form-group">
                        <label htmlFor="length">Długość (cm):</label>
                        <input
                            type="number"
                            id="length"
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
                        <label htmlFor="width">Szerokość (cm):</label>
                        <input
                            type="number"
                            id="width"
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
                        <label htmlFor="height">Wysokość (cm):</label>
                        <input
                            type="number"
                            id="height"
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
                        <label htmlFor="weight">Waga (kg):</label>
                        <input
                            type="number"
                            id="weight"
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
            </div>
            <div className="form-group">
                <label htmlFor="description">Opis:</label>
                <textarea
                    id="description"
                    name="description"
                    value={productData.description}
                    onChange={handleChange}
                    required
                />
            </div>

            <div className="form-group">
                <label htmlFor="images">Zdjęcia:</label>
                <input
                    type="file"
                    id="images"
                    multiple
                    onChange={handleImageChange}
                />
            </div>

            <button
                type="submit"
                className="btn btn-primary"
                disabled={isSubmitting}
            >
                {isSubmitting ? "Dodawanie..." : "Dodaj Produkt"}
            </button>
        </form>
    );
};

ProductForm.propTypes = {
    handleSubmit: PropTypes.func.isRequired,
    handleChange: PropTypes.func.isRequired,
    handleDimensionChange: PropTypes.func.isRequired,
    handleMainCategoryChange: PropTypes.func.isRequired,
    handleGroupCategoryChange: PropTypes.func.isRequired,
    handleSubCategoryChange: PropTypes.func.isRequired,
    handleImageChange: PropTypes.func.isRequired,
    productData: PropTypes.object.isRequired,
    mainCategories: PropTypes.array.isRequired,
    groupCategories: PropTypes.array,
    subCategories: PropTypes.array,
    selectedMainCategory: PropTypes.object,
    selectedGroupCategory: PropTypes.object,
    imageNames: PropTypes.array,
    isSubmitting: PropTypes.bool,
};

export default ProductForm;
