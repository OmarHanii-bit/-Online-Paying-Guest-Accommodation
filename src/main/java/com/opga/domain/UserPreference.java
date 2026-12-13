package com.opga.domain;

import jakarta.persistence.*;
import lombok.Getter;
import lombok.NoArgsConstructor;
import lombok.Setter;
import org.hibernate.annotations.OnDelete;
import org.hibernate.annotations.OnDeleteAction;
import org.hibernate.annotations.UpdateTimestamp;

import java.time.LocalDateTime;

@Entity
@Table(name = "user_preferences")
@Getter
@Setter
@NoArgsConstructor
public class UserPreference {

    /** The account id is also the primary key: at most one preference row per account. */
    @Id
    @Column(name = "user_id")
    private Long userId;

    @Column(nullable = false, length = 8)
    private Theme theme = Theme.DARK;

    @Column(length = 4)
    private LanguageCode language;

    @Column(name = "notify_interest", nullable = false)
    private boolean notifyInterest = true;

    @Column(name = "notify_rating", nullable = false)
    private boolean notifyRating = true;

    @Column(name = "notify_new_listings", nullable = false)
    private boolean notifyNewListings = true;

    @UpdateTimestamp
    @Column(name = "updated_at", nullable = false)
    private LocalDateTime updatedAt;

    @OneToOne(fetch = FetchType.LAZY)
    @JoinColumn(name = "user_id", insertable = false, updatable = false)
    @OnDelete(action = OnDeleteAction.CASCADE)
    private User user;
}
