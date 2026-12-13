import React, { useState } from "react";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import {
    faChevronLeft,
    faChevronRight,
} from "@fortawesome/free-solid-svg-icons";
import "../../css/TopPaginationComponent.css";

export default function TopPaginationComponent({
    totalPages,
    currentPage,
    handlePageChange,
}) {
    const [inputPage, setInputPage] = useState(currentPage);

    const handleInputChange = (e) => {
        const value = e.target.value;
        // Allow only numbers and set the inputPage if valid
        if (/^\d*$/.test(value)) {
            setInputPage(value);
        }
    };

    const handleBlur = () => {
        // If input page is empty or invalid, reset it to current page
        let page = Number(inputPage);

        if (!page || page < 1) {
            page = 1; // Set to first page if input is invalid or less than 1
        } else if (page > totalPages) {
            page = totalPages; // Set to last page if input is greater than totalPages
        }

        setInputPage(page); // Update the displayed input to the valid page number

        // Call handlePageChange if the input page is different from the current page
        if (page !== currentPage) {
            handlePageChange(null, page);
        }
    };

    const handleKeyPress = (e) => {
        if (e.key === "Enter") {
            handleBlur(); // Trigger page change on Enter key
        }
    };

    return (
        <div className="pagination-container">
            <button
                className="pagination-btn"
                onClick={() => handlePageChange(null, currentPage - 1)}
                disabled={currentPage === 1}
            >
                <FontAwesomeIcon icon={faChevronLeft} />
            </button>
            <input
                type="text"
                className="current-page"
                value={inputPage}
                onChange={handleInputChange}
                onBlur={handleBlur}
                onKeyPress={handleKeyPress}
            />{" "}
            z <span className="total-pages">{totalPages}</span>
            <button
                className="pagination-btn"
                onClick={() => handlePageChange(null, currentPage + 1)}
                disabled={currentPage === totalPages}
            >
                <FontAwesomeIcon icon={faChevronRight} />
            </button>
        </div>
    );
}
