import React, { useEffect, useState } from "react";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faXmark } from "@fortawesome/free-solid-svg-icons";

const SearchComponent = ({ term, location }) => {
    const [searchTerm, setSearchTerm] = useState(() => {
        return sessionStorage.getItem(term) || "";
    });

    useEffect(() => {
        if (searchTerm === "") {
            sessionStorage.removeItem(term);
        } else {
            sessionStorage.setItem(term, searchTerm);
        }
    }, [searchTerm]);

    const handleSearch = (event) => {
        if (event.key === "Enter") {
            if (searchTerm !== "") {
                sessionStorage.removeItem("selectedCategory");
                window.location.href = location;
            } else {
                clearSearch();
            }
        }
    };

    const clearSearch = () => {
        setSearchTerm("");
        sessionStorage.removeItem(term);
    };

    return (
        <>
            <input
                type="text"
                placeholder="Szukaj..."
                value={searchTerm}
                onChange={(e) => setSearchTerm(e.target.value)}
                onKeyDown={handleSearch}
                className="search-input"
            />
            {searchTerm && (
                <button onClick={clearSearch} className="clear-search">
                    <FontAwesomeIcon icon={faXmark} />
                </button>
            )}
        </>
    );
};

export default SearchComponent;
