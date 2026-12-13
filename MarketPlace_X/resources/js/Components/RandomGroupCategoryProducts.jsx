import React, { useState, useEffect, useRef } from "react";
import axios from "axios";
import ProductCard from "@/Components/ProductCard";
import Loading from "@/Components/Loading";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faArrowLeft, faArrowRight } from "@fortawesome/free-solid-svg-icons";
import "../../css/RecentlyViewed.css";

export default function RandomGroupCategoryProducts({ auth }) {
  const [products, setProducts] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [selectedMainCategory, setSelectedMainCategory] = useState(null);
  const recentlyViewedRef = useRef(null);
  const [isHovered, setIsHovered] = useState(false);

  const fetchCategoriesAndProducts = async () => {
    setLoading(true);
    try {
      const categoriesResponse = await axios.get("/api/categories/list");
      const categories = categoriesResponse.data;

      const groupCategories = categories.flatMap((mainCategory) =>
        mainCategory.group_category.map((group) => ({
          group_category_id: group.group_category_id,
          name: group.name,
        })),
      );

      const mainCategories = categories.flatMap((mainCategory) => ({
        main_category_id: mainCategory.main_category_id,
        name: mainCategory.name,
      }));

      if (mainCategories.length === 0) {
        throw new Error("Brak dostępnych grup kategorii.");
      }

      const randomGroup =
        mainCategories[Math.floor(Math.random() * mainCategories.length)];
      setSelectedMainCategory(randomGroup);

      const productsResponse = await fetch(
        `/api/products/filter?main_category_id=${randomGroup.main_category_id}&filter_type=rating_desc`,
        //`/api/products/filter?group_category_id=1&filter_type=rating_desc`
      );

      if (!productsResponse.ok) {
        throw new Error(productsResponse.data.message || "Błąd API.");
      }

      const data = await productsResponse.json();

      setProducts(data.data || []);

      setError(null);
    } catch (error) {
      console.error("Błąd podczas ładowania danych:", error);
      setError(error.message || "Wystąpił błąd.");
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchCategoriesAndProducts();
  }, []);

  const scrollLeft = () => {
    const container = recentlyViewedRef.current;
    const productWidth = container.querySelector(".product-card").offsetWidth;
    const visibleProductsCount = Math.floor(
      container.offsetWidth / productWidth,
    );
    container.scrollBy({
      left: -(visibleProductsCount * productWidth),
      behavior: "smooth",
    });
  };

  const scrollRight = () => {
    const container = recentlyViewedRef.current;
    const productWidth = container.querySelector(".product-card").offsetWidth;
    const visibleProductsCount = Math.floor(
      container.offsetWidth / productWidth,
    );
    container.scrollBy({
      left: visibleProductsCount * productWidth,
      behavior: "smooth",
    });
  };

  if (loading) {
    return (
      <div className="recently-viewed-container">
        <Loading />
      </div>
    );
  }

  return (
    <>
      {products.length > 0 ? (
        <div
          className="recently-viewed-container"
          onMouseEnter={() => setIsHovered(true)}
          onMouseLeave={() => setIsHovered(false)}
        >
          <h1 className="h1-title">
            Najpopularniejsze produkty z kategorii:{" "}
            {selectedMainCategory ? selectedMainCategory.name : "Nieznana"}
          </h1>
          <div className="recently-viewed-grid-wrapper">
            {isHovered && products.length > 0 && (
              <>
                <FontAwesomeIcon
                  icon={faArrowLeft}
                  className="scroll-arrow left"
                  onClick={scrollLeft}
                />
                <FontAwesomeIcon
                  icon={faArrowRight}
                  className="scroll-arrow right"
                  onClick={scrollRight}
                />
              </>
            )}
            <div className="recently-viewed-grid" ref={recentlyViewedRef}>
              {products.map((product) => {
                const imageProduct = [{ path: product.image_product[0].path }];

                return (
                  <ProductCard
                    product={{
                      product_id: product.product_id,
                      name: product.name,
                      price: product.price,
                      image_product: imageProduct,
                    }}
                    key={product.id}
                    auth={auth}
                  />
                );
              })}
            </div>
          </div>
        </div>
      ) : (
        <></>
      )}
    </>
  );
}
