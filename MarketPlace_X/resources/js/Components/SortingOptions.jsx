import React from "react";
import "../../css/SortingOptions.css";

export default function SortingOptions({ sortOption, setSortOption }) {
    const handleSortChange = (event) => {
        const sortValue = event.target.value;
        setSortOption(sortValue); // Update the state
    };

    return (
        <div className="sorting-options">
            <label htmlFor="sort">Sortowanie</label>
            <select id="sort" value={sortOption} onChange={handleSortChange}>
                <option value="default">Domyślnie</option>
                <option value="price_asc">
                    Cena: od najniższej do najwyższej
                </option>
                <option value="price_desc">
                    Cena: od najwyższej do najniższej
                </option>
                <option value="rating_desc">Najwyżej oceniane</option>
                <option value="rating_asc">Najniżej oceniane</option>
                <option value="name_asc">Nazwa: A do Z</option>
                <option value="name_desc">Nazwa: Z do A</option>
            </select>
        </div>
    );
}
