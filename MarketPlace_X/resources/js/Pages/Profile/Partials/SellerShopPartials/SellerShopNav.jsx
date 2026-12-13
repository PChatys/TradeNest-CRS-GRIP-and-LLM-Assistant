import React, { useEffect, useState } from "react";
import { Link } from "@inertiajs/react";
import axios from "axios";

export default function SellerShopNav({ sellerId, sellerName }) {
    const [shopName, setShopName] = useState("Sklep");

    // Save sellerId to localStorage if available
    useEffect(() => {
        if (sellerId) {
            sessionStorage.setItem("sellerId", sellerId);
        }
    }, [sellerId]);

    return (
        <div className="SellerShop-nav">
            <div className="SellerShop-nav-content">
                <p>{sellerName}</p>
                <p>firma</p>
                <div className="SellerShop-nav-links">
                    <Link
                        className="SellerShop-link offers"
                        href={route("seller.shop", {
                            sellerId: sellerId,
                            sellerName: sellerName,
                        })}
                    >
                        Oferty
                    </Link>

                    <Link
                        className="SellerShop-link opinions"
                        href={route("seller.opinions", {
                            sellerId:
                                sellerId || sessionStorage.getItem("sellerId"),
                            sellerName: sellerName,
                        })}
                    >
                        Opinie
                    </Link>
                </div>
            </div>
        </div>
    );
}
