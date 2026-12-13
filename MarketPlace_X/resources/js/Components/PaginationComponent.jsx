import React from "react";
import { Pagination, Stack } from "@mui/material";
import "../../css/app.css";

const PaginationComponent = ({ currentPage, totalPages, handlePageChange }) => {
    return (
        <div className="pagination-container">
            <Stack spacing={2} className="pagination">
                <Pagination
                    count={totalPages}
                    shape="rounded"
                    page={currentPage}
                    onChange={handlePageChange}
                    variant="outlined"
                    color="primary"
                    sx={{
                        "& .MuiPaginationItem-root": {
                            color: "white",
                            border: "1px solid #949494",
                        },
                        "& .MuiPaginationItem-root.Mui-selected": {
                            color: "black",
                            backgroundColor: "#1877b3",
                        },
                        "& .MuiPaginationItem-root:hover": {
                            backgroundColor: "#6c6c6cb6",
                        },
                    }}
                />
            </Stack>
        </div>
    );
};

export default PaginationComponent;
